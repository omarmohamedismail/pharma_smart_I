<?php
$host     = "localhost";
$user     = "root";
$password = "";
$database = "pharmacy_db";

$mysqli = new mysqli($host, $user, $password, $database);
if ($mysqli->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");
?>
