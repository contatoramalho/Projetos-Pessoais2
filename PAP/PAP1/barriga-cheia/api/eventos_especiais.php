<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['data'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Data não fornecida']);
    exit;
}

$data = $_GET['data'];

// Verificar se já existe algum evento especial nesta data (incluindo pendentes)
$stmt = $conn->prepare("SELECT evento FROM reservas WHERE data = ? AND evento IN ('casamentos', 'batizados', 'aniversarios', 'empresa') AND estado IN ('Pendente', 'Confirmada', 'em verificação')");
$stmt->bind_param('s', $data);
$stmt->execute();
$result = $stmt->get_result();

$eventos_especiais = [];
while ($row = $result->fetch_assoc()) {
    $eventos_especiais[] = $row['evento'];
}
$stmt->close();

// Verificar se há qualquer reserva nesta data
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM reservas WHERE data = ? AND estado IN ('Pendente', 'Confirmada', 'em verificação')");
$stmt->bind_param('s', $data);
$stmt->execute();
$stmt->bind_result($total_reservas);
$stmt->fetch();
$stmt->close();

echo json_encode([
    'tem_evento_especial' => !empty($eventos_especiais),
    'tem_qualquer_reserva' => $total_reservas > 0,
    'total_reservas' => $total_reservas,
    'eventos' => $eventos_especiais
]);
?> 