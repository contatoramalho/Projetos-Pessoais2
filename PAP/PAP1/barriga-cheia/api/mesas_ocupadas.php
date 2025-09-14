<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
$data = $_GET['data'] ?? '';
if (!$data) {
    echo json_encode(["error" => "Sem data"]);
    exit;
}
// Debug: log data recebida
//file_put_contents('debug_mesas_ocupadas.txt', date('c')." DATA: ".$data."\n", FILE_APPEND);
$stmt = $conn->prepare("SELECT rm.id_mesa, m.numero FROM reserva_mesa rm JOIN mesas m ON rm.id_mesa = m.id_mesa WHERE rm.data = ?");
if (!$stmt) {
    echo json_encode(["error" => "Erro na query"]);
    exit;
}
$stmt->bind_param('s', $data);
$stmt->execute();
$result = $stmt->get_result();
$ocupadas = [];
$ocupadas_detalhes = [];
while ($row = $result->fetch_assoc()) {
    $ocupadas[] = (int)$row['id_mesa'];
    $ocupadas_detalhes[] = [
        'id_mesa' => (int)$row['id_mesa'],
        'numero' => (int)$row['numero']
    ];
}
echo json_encode($ocupadas_detalhes);
exit; 