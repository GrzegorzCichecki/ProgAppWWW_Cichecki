<?php
$bazadanych2 = "";
$host2 = "";
$username2 = "";
$password2 = "";
$charset2 = "";
$dsn2 = "mysql:host=$host2;dbname=$bazadanych2;charset=$charset2";
$opcje2 = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_EMULATE_PREPARES => false];
try {$pdo2 = new PDO($dsn2,$username2,$password2,$opcje2);}
catch(PDOException $e) {http_response_code(500);}
?>