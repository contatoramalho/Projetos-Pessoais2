<?php
// Ligar à base de dados
$conn = new mysqli("localhost", "i233336", "i233336", "i233336_SistemaReservas");
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Agora podes fazer consultas, por exemplo:
$stmt = $conn->prepare("SELECT * FROM reservas WHERE estado = ?");
$estado = 'Confirmada';
$stmt->bind_param("s", $estado);
$stmt->execute();
$result = $stmt->get_result();

while ($reserva = $result->fetch_assoc()) {
    echo $reserva['nome'] . "<br>";
}

$stmt->close();
$conn->close();
?>