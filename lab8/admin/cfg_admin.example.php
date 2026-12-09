<?php
$bazadanych = "";
$host = "";
$username = "";
$password = "";
$passwordhash = password_hash($password, PASSWORD_DEFAULT);
$charset = "utf8mb4";
$dsn = "mysql:host=$host;dbname=$bazadanych;charset=$charset";
$opcje = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_EMULATE_PREPARES => false];
try {$pdo = new PDO($dsn,$username,$password,$opcje);}
catch(PDOException $e) {http_response_code(500);}
?>