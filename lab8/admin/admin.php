<?php	

if (isset($_SERVER['HTTPS']))
{
$http = true;
}
else
{
$http = false;
}
session_set_cookie_params([
        'secure'   => $http,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

session_start();
require_once  __DIR__."/cfg_admin.php";
require_once  __DIR__."/cfg_auth.php";
require_once __DIR__ . '/../vendor/autoload.php';
$config = HTMLPurifier_Config::createDefault();
$config->set('Core.Encoding', 'UTF-8');
$config->set('HTML.SafeIframe', true);
$config->set('URI.SafeIframeRegexp', '%^(https?:)?//(www\.youtube\.com/embed/|player\.vimeo\.com/video/)%');
$config->set('Attr.AllowedClasses', null); 
$config->set('Attr.EnableID', true);
$purifier = new HTMLPurifier($config);


function FormularzLogowania($pdo2){
	if((!isset($_POST["login"]) || !isset($_POST["haslo"]) )&& !isset($_SESSION["admin_zalogowany"])){
	echo "
	<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">
	<label for=\"login\">Login:</label>
	<input type=\"text\" id=\"login\" name=\"login\" required> 
	<label for=\"haslo\">Hasło:</label>
	<input type=\"password\" id=\"haslo\" name=\"haslo\" required> 
	<button type=\"submit\" id=\"wysylanie\">Zaloguj</button>
	</form>
	";
	echo "
	<a href=\"../reset_hasla.php\">Nie pamiętam hasła</a>
	";
	
	}
	elseif (isset($_POST["login"]) && isset($_POST["haslo"]) && !isset($_SESSION["admin_zalogowany"])){
		try{
	$zapytanko2 = $pdo2 -> prepare("SELECT id, login ,email, password_hash,session_version FROM admin_accounts WHERE login = ? ");
	$zapytanko2->execute([$_POST["login"]]);
	$odpowiedz = $zapytanko2 -> fetch(PDO::FETCH_ASSOC);
	}
		catch(PDOException $e){echo "błąd zapytania   "; $odpowiedz = null;  }
	if ($odpowiedz != null){
	if($_POST["login"]===$odpowiedz["login"] && password_verify($_POST["haslo"], $odpowiedz["password_hash"]) ){
		session_regenerate_id(true);
		$_SESSION['admin_zalogowany'] = true;
		$_SESSION['admin_id'] = (int)$odpowiedz['id'];
		$_SESSION['admin_session_version'] = $odpowiedz['session_version'];
		$_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
		echo"<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">
		<input type=\"hidden\" value=\"1\" name=\"wyloguj\" hidden>
		<input type=\"hidden\" value=\"".$_SESSION['csrf_admin']."\" hidden name=\"token\" >
	<button type=\"submit\" id=\"wyloguj\">Wyloguj</button>
	
	</form>";
	
		echo "<a href=\"admin.php?\"><button type=\"button\">powrót do listy</button></a><br>";

	
	}
	}
	else{
		echo "
	<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">
	<label for=\"login\">Login:</label>
	<input type=\"text\" id=\"login\" name=\"login\" required> 
	<label for=\"haslo\">Hasło:</label>
	<input type=\"password\" id=\"haslo\" name=\"haslo\" required> 
	<button type=\"submit\" id=\"wysylanie\">Zaloguj</button>
	</form>
	<h2 style=\"color:red\">Nieprawidłowy login lub hasło</h2>
	";
}}
	
	
	elseif(isset($_SESSION["admin_zalogowany"])){
		echo"<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">
		<input type=\"hidden\" value=\"1\" name=\"wyloguj\" hidden>
		<input type=\"hidden\" value=\"".$_SESSION['csrf_admin']."\" hidden name=\"token\" >
	<button type=\"submit\" id=\"wyloguj\">Wyloguj</button>
	</form>";
	echo "<a href=\"admin.php?\"><button type=\"button\">powrót do listy</button></a><br>";
	}
	else{
		echo "
	<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">
	<label for=\"login\">Login:</label>
	<input type=\"text\" id=\"login\" name=\"login\" required> 
	<label for=\"haslo\">Hasło:</label>
	<input type=\"password\" id=\"haslo\" name=\"haslo\" required> 
	<button type=\"submit\" id=\"wysylanie\">Zaloguj</button>
	</form>
	<h2 style=\"color:red\">Nieprawidłowy login lub hasło</h2>
	";
	}
	}


function ListaPodstron($pdo){
	try{
	$zapytanko = $pdo -> prepare("SELECT id, alias, page_title,status FROM page_list  ORDER BY id");
	$zapytanko->execute();
	$odpowiedz = $zapytanko -> fetchAll(PDO::FETCH_ASSOC);
	}
		catch(PDOException $e){echo "błąd zapytania   "; $odpowiedz = null;  }
	if ($odpowiedz != null){
		echo "<table>
		<tr>
		<td>id</td>
		<td>alias</td>
		<td>tytul</td>
		<td>status</td>
		<td>akcje</td>

		</tr>
		";
		forEach ($odpowiedz as $rekord){
			echo "
			<tr>
		<td>".$rekord["id"]."</td>
		<td>".$rekord["alias"]."</td>
		<td>".$rekord["page_title"]."</td>
		<td>".$rekord["status"]."</td>
		<td>
		<a href=\"admin.php?id=".$rekord["id"]."&akcja=edycja\"><button type=\"button\">edytuj</button></a>
		<a href=\"admin.php?id=".$rekord["id"]."&akcja=usuwanie\"><button type=\"button\">usuń</button></a>
		</td>
		</tr>
		";
		}
		echo "</table>";

		echo "<a href=\"admin.php?id=0&akcja=dodawanie\"><button type=\"button\">dodaj nową stronę</button></a>";
		
		
	}
	else {
		echo "brak podstron lub błąd  ";  
	}
		
}
function EdytujPodstrone($pdo, $id){

	try{
	$zapytanko = $pdo -> prepare("SELECT id, alias, page_title, page_content, status FROM page_list  WHERE id = ?");
	$zapytanko->execute([$id]);
	$odpowiedz = $zapytanko -> fetch(PDO::FETCH_ASSOC);
	}
		catch(PDOException $e){echo "błąd zapytania   "; $odpowiedz = null; }
		
	if($odpowiedz != null){

		echo " 
		<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">
		<input type=\"number\" id=\"idformularz\" name=\"idformularz\" value=\"".$_GET["id"]."\" hidden readonly>
		<input type=\"text\" id=\"wybor\" name=\"wybor\" value=\"edycja\"	hidden  readonly>
	<input type=\"hidden\" value=\"".$_SESSION['csrf_admin']."\" hidden name=\"token\" >
		<label for=\"tytul\">Tytuł: </label>
		<input type=\"text\" name=\"tytul\" id=\"tytul\" value=\" ".$odpowiedz["page_title"]." \">
		<label for=\"tresc\">Treść: </label>
		<input type=\"textarea\" id=\"tresc\" name=\"tresc\" value=\" ".htmlspecialchars($odpowiedz["page_content"])." \">
		<label for=\"opublikowana\">Czy opublikowana: </label>
		<input type=\"checkbox\" id=\"opublikowana\" name=\"opublikowana\" value=\"opublikowana\">
		<button type=\"submit\">prześlij</button>
		</form>
		";
		 
	}
	else{
		echo "<p>strona o podanym id nie istnieje</p>";
		 
	}
}
function DodajNowaPodstrone(){
	echo " 
		<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">

		<input type=\"text\" id=\"wybor\" name=\"wybor\" value=\"dodawanie\"	hidden  readonly>
	<label for=\"alias\">Alias: </label>
		<input type=\"text\" name=\"alias\" id=\"alias\"  \">
		<label for=\"tytul\">Tytuł: </label>
		<input type=\"text\" name=\"tytul\" id=\"tytul\"  \">
		<input type=\"hidden\" value=\"".$_SESSION['csrf_admin']."\" hidden name=\"token\" >
		<label for=\"tresc\">Treść: </label>
		<input type=\"textarea\" id=\"tresc\" name=\"tresc\" >
		<label for=\"opublikowana\">Czy opublikowana: </label>
		<input type=\"checkbox\" id=\"opublikowana\" name=\"opublikowana\" value=\"opublikowana\">
		<button type=\"submit\">prześlij</button>
		</form>
		";
		 
}

function UsunPodstrone($pdo, $id){
	if ((int)$id!== 1){
	try{
	$zapytanko = $pdo -> prepare("SELECT alias FROM page_list  WHERE id = ?");
	$zapytanko->execute([$id]);
	$odpowiedz = $zapytanko -> fetch(PDO::FETCH_ASSOC);
	}
		catch(PDOException $e){echo "błąd zapytania   "; $odpowiedz = null;  }
	if($odpowiedz != null){
	echo "potwierdź usunięcie strony id: ".$id." alias: \"".$odpowiedz["alias"]."\"?";
	echo "<form class=\"formularzeadminowe\" method=\"POST\" action=\"admin.php\">
	<input type=\number\" name=\"idusuwanie\" id=\"idusuwanie\" value=\"".$id."\" hidden>
	<input type=\"hidden\" value=\"".$_SESSION['csrf_admin']."\" hidden name=\"token\" >
	<input type=\text\" name=\"aliasdousuniecia\" id=\"aliasdousuniecia\" value=\"".$odpowiedz["alias"]."\" hidden>
	<input type=\text\" name=\"wybor\" id=\"wybor\" value=\"usuwanie\" hidden>
	<button type=\"submit\">potwierdzam</button>
	</form>";}
	else{echo "błąd";  }
	}
else{ echo "nie mozna usunac strony głównej";}
}

if(isset($_POST["wyloguj"])){
	
	if(hash_equals($_SESSION['csrf_admin'], $_POST['token'])){
	if($_POST["wyloguj"]== 1){
		unset($_SESSION['admin_zalogowany']);
		unset($_SESSION['admin_id']);
		unset($_SESSION['csrf_admin']);
		unset($_SESSION['admin_session_version']);
	}}
	else{http_response_code(403);}
}



if(isset($_SESSION['admin_zalogowany'])&& isset($_SESSION['admin_session_version'])){
if(isset($_POST["wybor"])){
	
	if(hash_equals($_SESSION['csrf_admin'], $_POST['token'])){
	
	
	
	if( $_POST["wybor"]==="edycja"){
			if (is_string($_POST["tytul"]) &&is_string($_POST["tresc"])  ){
		try{
			if (isset($_POST['opublikowana']) && $_POST['opublikowana'] == 'opublikowana'){
				$statusformularz = 1;
			}
			else {$statusformularz = 0;}
		if ($_POST["idformularz"]==1){$statusformularz = 1;}
			
	$oczyszczone = $purifier->purify($_POST["tresc"]);
	$zapytanko = $pdo -> prepare("UPDATE page_list SET page_title =?,status=?,page_content=? WHERE id=?");
	$zapytanko->execute([htmlspecialchars($_POST["tytul"]),$statusformularz,$oczyszczone,$_POST["idformularz"]]);

	}
			catch(PDOException $e){echo "błąd zapytania   "; $odpowiedz = null;}}
			else{http_response_code(400);}
	
	}
	elseif ($_POST["wybor"]==="dodawanie"){
		if (is_string($_POST["tytul"]) &&is_string($_POST["tresc"])  ){
		try{
			if (isset($_POST['opublikowana']) && $_POST['opublikowana'] == 'opublikowana'){
				$statusformularz = 1;
			}
			else {$statusformularz = 0;}
		$oczyszczone = $purifier->purify($_POST["tresc"]);
	$zapytanko = $pdo -> prepare("INSERT INTO page_list( alias, page_title, page_content, status)  VALUES(?,?,?,?)");
	$zapytanko->execute([htmlspecialchars($_POST["alias"]),htmlspecialchars($_POST["tytul"]),$oczyszczone,$statusformularz]);

	}
		catch(PDOException $e){echo "błąd zapytania   "; echo $e; $odpowiedz = null;}
	
	}else{http_response_code(400);}}
	elseif ($_POST["wybor"]==="usuwanie"){
		try{

	$zapytanko = $pdo -> prepare("DELETE FROM page_list WHERE id=?");
	$zapytanko->execute([$_POST["idusuwanie"]]);

	}
		catch(PDOException $e){echo "błąd zapytania   "; $odpowiedz = null;}
	}
	
}}
else{http_response_code(403);}
}
echo "<a href=\"../index.php\">wróć na stronę główną</a> <br>";

FormularzLogowania($pdo2);
if(isset($_SESSION['admin_zalogowany']) && isset($_SESSION['admin_id']) && isset($_SESSION['admin_session_version'])){
	try{
		$spr2 = $pdo2 -> prepare("SELECT session_version FROM admin_accounts WHERE id = ?");
		$spr2->execute([$_SESSION['admin_id']]);
		$wersja2 = $spr2 -> fetch(PDO::FETCH_ASSOC);
	}
	catch(PDOException $e){echo "błąd zapytania   "; $wersja2 = null;}

	if($wersja2 == null || $wersja2["session_version"] != $_SESSION['admin_session_version']){
		unset($_SESSION['admin_zalogowany']);
		unset($_SESSION['admin_id']);
		unset($_SESSION['csrf_admin']);
		unset($_SESSION['admin_session_version']);
	}
}

if(isset($_SESSION['admin_zalogowany'])){
if(isset($_GET["akcja"]) && isset($_GET["id"])){

	if($_GET["akcja"] ==="edycja"){
		EdytujPodstrone($pdo, $_GET["id"]);
	}
	elseif ($_GET["akcja"] ==="dodawanie" && $_GET["id"]==="0"){
		DodajNowaPodstrone();
	}
	elseif ($_GET["akcja"] ==="usuwanie" ){
		UsunPodstrone($pdo,$_GET["id"]);
	}
	else{
		
		}

}

else{
		ListaPodstron($pdo);
		}
}
?>