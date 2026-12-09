<?php
if (isset($_SERVER['HTTPS'])) {
	$http = true;
} else {
	$http = false;
}

session_set_cookie_params([
	'secure'   => $http,
	'httponly' => true,
	'samesite' => 'Lax',
]);

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/admin/cfg_auth.php';
require_once __DIR__ . '/contact.php';

if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['haslo1']) || isset($_POST['haslo2'])) {
		if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token'])) {
			http_response_code(403);
			exit("Brak tokenu CSRF");
		}
		SprawdzCsrf($_POST['csrf_token']);

		$token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
		$haslo1 = isset($_POST['haslo1']) && is_string($_POST['haslo1']) ? $_POST['haslo1'] : '';
		$haslo2 = isset($_POST['haslo2']) && is_string($_POST['haslo2']) ? $_POST['haslo2'] : '';

		if (strlen($token) !== 64 || !ctype_xdigit($token)) {
			http_response_code(400);
			exit("Niepoprawny kod resetu");
		}

		if ($haslo1 !== $haslo2 || mb_strlen($haslo1, 'UTF-8') < 12 || strlen($haslo1) > 72) {
			http_response_code(400);
			exit("Hasła muszą być zgodne, mieć co najmniej 12 znaków i najwyżej 72 bajty");
		}

		$nowyHash = password_hash($haslo1, PASSWORD_DEFAULT);
		$skrotTokenu = hash('sha256', $token);

		try {
			$upd = $pdo2 -> prepare("
				UPDATE admin_accounts
				SET password_hash = ?,
					reset_token_hash = NULL,
					reset_expires_at = NULL,
					session_version = session_version + 1
				WHERE reset_token_hash = ?
				  AND reset_expires_at > UTC_TIMESTAMP()
			");
			$upd -> execute([$nowyHash, $skrotTokenu]);

			if ($upd -> rowCount() !== 1) {
				http_response_code(400);
				exit("Kod jest niepoprawny, zużyty lub wygasł");
			}
		} catch (PDOException $e) {
			http_response_code(500);
			exit("Błąd zapytania");
		}

		header('Location: admin/admin.php', true, 303);
		exit;
	} else {
		PrzypomnijHaslo($pdo2);
	}
}
?>
<!DOCTYPE html>
<html lang="pl-PL">
<head>
	<meta charset="UTF-8">
	<title>Reset hasła</title>
	<link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="tresc">
<?php
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
	$tokenGet = is_string($_GET['token']) ? $_GET['token'] : '';

	if (strlen($tokenGet) !== 64 || !ctype_xdigit($tokenGet)) {
		http_response_code(400);
		echo "<p>Niepoprawny kod resetu.</p>";
	} else {
		$rekord = null;
		try {
			$stmt = $pdo2 -> prepare("
				SELECT id
				FROM admin_accounts
				WHERE reset_token_hash = ?
				  AND reset_expires_at > UTC_TIMESTAMP()
			");
			$stmt -> execute([hash('sha256', $tokenGet)]);
			$rekord = $stmt -> fetch(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			echo "<p>Błąd zapytania</p>";
			$rekord = null;
		}

		if ($rekord == null || $rekord === false) {
			http_response_code(400);
			echo "<p>Link resetujący jest niepoprawny, zużyty lub wygasł.</p>";
		} else {
			$tokenBezpieczny = htmlspecialchars($tokenGet, ENT_QUOTES, 'UTF-8');
			echo "
			<form method=\"POST\" action=\"reset_hasla.php\" class=\"formularzeadminowe\">
				<input type=\"hidden\" name=\"csrf_token\" value=\"{$csrf}\">
				<input type=\"hidden\" name=\"token\" value=\"{$tokenBezpieczny}\">
				<label for=\"haslo1\">Nowe hasło:</label>
				<input type=\"password\" id=\"haslo1\" name=\"haslo1\" required>
				<label for=\"haslo2\">Powtórz nowe hasło:</label>
				<input type=\"password\" id=\"haslo2\" name=\"haslo2\" required>
				<button type=\"submit\">Ustaw nowe hasło</button>
			</form>
			";
		}
	}
} else {
	if (isset($_GET['wyslano']) && $_GET['wyslano'] === '1') {
		echo "<p>Jeśli adres należy do konta, sprawdź skrzynkę</p>";
	}

	echo "
	<form method=\"POST\" action=\"reset_hasla.php\" class=\"formularzeadminowe\">
		<input type=\"hidden\" name=\"csrf_token\" value=\"{$csrf}\">
		<label for=\"email\">Adres e-mail konta:</label>
		<input type=\"email\" id=\"email\" name=\"email\" required>
		<button type=\"submit\">Wyślij link resetujący</button>
	</form>
	";
}
?>
<a href="admin/admin.php">Powrót do logowania</a>
</main>
</body>
</html>