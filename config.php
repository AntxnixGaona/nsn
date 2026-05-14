<?php
$host = 'localhost';
$db   = 'marketplace';
$user = 'admin';
$pass = 'admin123';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
