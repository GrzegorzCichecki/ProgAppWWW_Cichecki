<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function PrzypomnijHaslo($pdo2){
	if(!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token'])){
			http_response_code(403);
			echo "<p>Brak tokenu CSRF</p>";
			return;
		}
		SprawdzCsrf($_POST['csrf_token']);
		SprawdzRateLimit('ostatnia_proba_reset');
		
		if(!isset($_POST['email']) || !is_string($_POST['email'])){
			http_response_code(400);
			echo "<p>Niepoprawny adres e-mail</p>";
			return;
		}
		$email = trim($_POST['email']);
		if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
			http_response_code(400);
			echo "<p>Niepoprawny adres e-mail</p>";
			return;
		}
		$_SESSION['ostatnia_proba_reset'] = time();
		
		try{
			$zapytanie = $pdo2 -> prepare("SELECT id, email FROM admin_accounts WHERE email = ?");
			$zapytanie -> execute([$email]);
			$konto = $zapytanie -> fetch(PDO::FETCH_ASSOC);
		}
		catch(PDOException $e){
			echo "<p>Błąd zapytania</p>";
			$konto = null;
		}
		
		if ($konto != null && $konto!= false){
			try{
				$kod=hash('sha256', bin2hex(random_bytes(32)));
				$skrotKodu = hash('sha256', $kod);
			$zapytanie = $pdo2 -> prepare("UPDATE admin_accounts SET reset_token_hash = ?, reset_expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE) WHERE email = ?");
			$zapytanie -> execute([$skrotKodu,$email]);
			$kontoupdate = $zapytanie -> fetch(PDO::FETCH_ASSOC);
			$cfg = require __DIR__ . '/cfg_mail.php';
			$link = rtrim($cfg['app_base_url'], '/') . '/reset_hasla.php?token=' . $kod;
			$trescMaila = "Aby ustawić nowe hasło do panelu, wejdź w link (ważny 15 minut):\n" . $link;

			WyslijSmtp($konto['email'], 'Reset hasła do panelu', $trescMaila, null);
		}
		catch(PDOException $e){
			echo "<p>Błąd zapytania</p>";
			$konto = null;
		}}
		header('Location: reset_hasla.php?wyslano=1', true, 303);
		exit;
		
}

function WyslijSmtp(string $to, string $subject, string $body, ?string $replyTo = null): bool
{
    $cfg = require __DIR__ . '/cfg_mail.php';
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $cfg['smtp_host'];
        $mail->Port = $cfg['smtp_port'];
        $mail->SMTPAuth = false;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom($cfg['from_email'], $cfg['from_name']);
        $mail->addAddress($to);

        if ($replyTo !== null) {
            $mail->addReplyTo($replyTo);
        }

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;

        return $mail->send();
    } catch (Exception $e) {
        error_log('Blad SMTP: ' . $e->getMessage());
        return false;
    }
}

function SprawdzCsrf(string $tokenZFormularza): void
{
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $tokenZFormularza)
    ) {
        http_response_code(403);
        exit('Nieprawidłowy token bezpieczeństwa (403).');
    }
}

function SprawdzRateLimit(string $kluczSesji, int $sekundy = 30): void
{
    $teraz = time();
    if (isset($_SESSION[$kluczSesji]) && ($teraz - $_SESSION[$kluczSesji]) < $sekundy) {
        http_response_code(429);
        exit('Zbyt wiele prób. Odczekaj 30 sekund (429).');
    }
}

function PokazKontakt(array $dane = [], string $blad = ''): string
{
    $email = htmlspecialchars($dane['email'] ?? '', ENT_QUOTES, 'UTF-8');
    $temat = htmlspecialchars($dane['temat'] ?? '', ENT_QUOTES, 'UTF-8');
    $tresc = htmlspecialchars($dane['tresc'] ?? '', ENT_QUOTES, 'UTF-8');
    $csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');

    $html = '';

    if (isset($_GET['sent']) && $_GET['sent'] === '1') {
        $html .= '<p class="komunikat-sukces">Wiadomość została wysłana.</p>';
    }

    if ($blad !== '') {
        $html .= '<p class="komunikat-blad">' . htmlspecialchars($blad, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    $html .= "
    <form method=\"POST\" action=\"index.php?idp=kontakt\" class=\"formularz_kontakt\">
        <input type=\"hidden\" name=\"csrf_token\" value=\"{$csrf}\">

        <label for=\"email\">Adres e-mail:</label>
        <input type=\"email\" id=\"email\" name=\"email\" value=\"{$email}\" required>

        <label for=\"temat\">Temat:</label>
        <input type=\"text\" id=\"temat\" name=\"temat\" value=\"{$temat}\" required>

        <label for=\"tresc\">Wiadomość:</label>
        <textarea id=\"tresc\" name=\"tresc\" required>{$tresc}</textarea>

        <button type=\"submit\">Wyślij wiadomość</button>
    </form>";

    return $html;
}

function WyslijMailKontakt(): string
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return PokazKontakt();
    }
    if (
        !is_string($_POST['email'] ?? null) ||
        !is_string($_POST['temat'] ?? null) ||
        !is_string($_POST['tresc'] ?? null)
    ) {
        http_response_code(400);
        return PokazKontakt([], 'Nieprawidłowy format przesłanych pól.');
    }


    SprawdzCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '');
    SprawdzRateLimit('ostatnia_proba_kontakt', 30);


    $email = trim($_POST['email']);
    $temat = trim($_POST['temat']);
    $tresc = trim($_POST['tresc']);

    $dane = [
        'email' => $email,
        'temat' => $temat,
        'tresc' => $tresc,
    ];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        return PokazKontakt($dane, 'Podaj poprawny adres e-mail.');
    }

    if (mb_strlen($temat, 'UTF-8') < 3 || mb_strlen($temat, 'UTF-8') > 120) {
        http_response_code(400);
        return PokazKontakt($dane, 'Temat musi zawierać od 3 do 120 znaków.');
    }

    if (mb_strlen($tresc, 'UTF-8') < 10 || mb_strlen($tresc, 'UTF-8') > 2000) {
        http_response_code(400);
        return PokazKontakt($dane, 'Treść wiadomości musi zawierać od 10 do 2000 znaków.');
    }


    $_SESSION['ostatnia_proba_kontakt'] = time();

 
    $cfg = require __DIR__ . '/cfg_mail.php';
    $pelnaTresc = "Od: " . $email . "\nTemat klienta: " . $temat . "\n\nTreść:\n" . $tresc;

    if (!WyslijSmtp($cfg['contact_to'], 'Nowa wiadomość z formularza kontaktowego', $pelnaTresc, $email)) {
        http_response_code(503);
        return PokazKontakt($dane, 'Usługa pocztowa jest chwilowo niedostępna. Spróbuj ponownie później.');
    }


    header('Location: index.php?idp=kontakt&sent=1', true, 303);
    exit;
}