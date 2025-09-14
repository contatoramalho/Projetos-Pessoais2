<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename=mesas.xls');

echo '<html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1" style="border-collapse:collapse; font-family:Arial; font-size:12px;">';
echo '<tr style="background:#e94e1b; color:#fff; font-weight:bold;">';
echo '<th>ID</th><th>Número</th><th>Capacidade</th>';
echo '</tr>';

$sql = "SELECT * FROM mesas ORDER BY numero";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo '<tr>';
    echo '<td>' . $row['id_mesa'] . '</td>';
    echo '<td>' . htmlspecialchars($row['numero']) . '</td>';
    echo '<td>' . htmlspecialchars($row['capacidade']) . '</td>';
    echo '</tr>';
}
echo '</table></body></html>';
exit; 