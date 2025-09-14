<?php
$servername = "localhost";
$username = "i233336";
$password = "i233336";
$dbname = "i233336_SistemaReservas";

// Criar conexão
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexão
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>