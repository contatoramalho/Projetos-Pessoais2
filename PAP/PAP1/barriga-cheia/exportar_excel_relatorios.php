<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename=relatorios.xls');

echo '<html><head><meta charset="UTF-8"></head><body>';

echo '<h3 style="color:#e94e1b;">Reservas nos Últimos 6 Meses</h3>';
// Reservas por mês (últimos 6 meses)
$result = $conn->query("
  SELECT DATE_FORMAT(data, '%Y-%m') as mes, COUNT(*) as total,
         SUM(CASE WHEN estado = 'Confirmada' THEN 1 ELSE 0 END) as confirmadas,
         SUM(CASE WHEN estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas
  FROM reservas
  WHERE data >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY DATE_FORMAT(data, '%Y-%m')
  ORDER BY mes
");
$reservas_mes = $result->fetch_all(MYSQLI_ASSOC);
echo '<table border="1" style="border-collapse:collapse; font-family:Arial; font-size:12px; margin-bottom:24px;">';
echo '<tr style="background:#e94e1b; color:#fff; font-weight:bold;">';
echo '<th>Mês</th><th>Total de Reservas</th><th>Confirmadas</th><th>Canceladas</th>';
echo '</tr>';
foreach ($reservas_mes as $row) {
    echo '<tr>';
    echo '<td>' . htmlspecialchars($row['mes']) . '</td>';
    echo '<td>' . $row['total'] . '</td>';
    echo '<td>' . $row['confirmadas'] . '</td>';
    echo '<td>' . $row['canceladas'] . '</td>';
    echo '</tr>';
}
echo '</table>';

echo '<h3 style="color:#e94e1b;">Faturamento Estimado</h3>';
// Faturamento estimado por mês (últimos 6 meses)
$result = $conn->query("
  SELECT DATE_FORMAT(data, '%Y-%m') as mes,
         SUM(
           CASE 
             WHEN evento = 'casual' THEN n_pessoas * 40
             WHEN evento = 'aniversarios' THEN n_pessoas * 50
             WHEN evento = 'casamentos' THEN n_pessoas * 350
             WHEN evento = 'batizados' THEN n_pessoas * 300
             WHEN evento = 'empresa' THEN n_pessoas * 60
             ELSE n_pessoas * 40
           END
         ) as estimativa
  FROM reservas
  WHERE data >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    AND estado = 'Confirmada'
  GROUP BY DATE_FORMAT(data, '%Y-%m')
  ORDER BY mes
");
$faturamento_mes = $result->fetch_all(MYSQLI_ASSOC);
echo '<table border="1" style="border-collapse:collapse; font-family:Arial; font-size:12px;">';
echo '<tr style="background:#e94e1b; color:#fff; font-weight:bold;">';
echo '<th>Mês</th><th>Faturamento Estimado (€)</th>';
echo '</tr>';
foreach ($faturamento_mes as $row) {
    echo '<tr>';
    echo '<td>' . htmlspecialchars($row['mes']) . '</td>';
    echo '<td>' . number_format($row['estimativa'], 2, ',', '.') . '</td>';
    echo '</tr>';
}
echo '</table>';
echo '</body></html>';
exit; 