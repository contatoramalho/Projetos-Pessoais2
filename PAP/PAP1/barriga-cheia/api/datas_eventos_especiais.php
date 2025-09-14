<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

header('Content-Type: application/json');

// Buscar todas as datas que têm eventos especiais
$stmt = $conn->prepare("SELECT DISTINCT data FROM reservas WHERE evento IN ('casamentos', 'batizados', 'aniversarios', 'empresa') AND estado IN ('Pendente', 'Confirmada', 'em verificação')");
$stmt->execute();
$result = $stmt->get_result();

$datas_eventos_especiais = [];
while ($row = $result->fetch_assoc()) {
    $datas_eventos_especiais[] = $row['data'];
}
$stmt->close();

echo json_encode($datas_eventos_especiais);
?> 