<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
header('Content-Type: application/json');
$datas = [];
$sql = "SELECT data FROM reservas WHERE estado IN ('Pendente','Confirmada','em verificação') GROUP BY data HAVING SUM(n_pessoas) >= 276";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $datas[] = $row['data'];
}
// Também bloquear dias com eventos especiais
$eventos_especiais = ["casamentos", "batizados", "aniversarios", "empresa"];
$in = "'" . implode("','", $eventos_especiais) . "'";
$sql2 = "SELECT DISTINCT data FROM reservas WHERE estado IN ('Pendente','Confirmada','em verificação') AND evento IN ($in)";
$result2 = $conn->query($sql2);
while ($row = $result2->fetch_assoc()) {
    if (!in_array($row['data'], $datas)) {
        $datas[] = $row['data'];
    }
}
echo json_encode($datas); 