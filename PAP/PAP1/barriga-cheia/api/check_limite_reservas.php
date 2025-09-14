<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
header('Content-Type: application/json');
$data = $_GET['data'] ?? '';
$limite = false;
if ($data) {
    $stmt = $conn->prepare("SELECT SUM(n_pessoas) FROM reservas WHERE data = ? AND estado IN ('Pendente','Confirmada','em verificação')");
    $stmt->bind_param('s', $data);
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    $limite = ($total >= 276);
}
echo json_encode(['limite' => $limite]); 