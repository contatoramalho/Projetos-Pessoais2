<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Imprimir/Exportar PDF - Relatórios</title>
  <style>
    body { font-family: Arial, sans-serif; background: #fff; margin: 0; padding: 2rem; }
    h2 { text-align: center; color: #e94e1b; margin-bottom: 2rem; }
    table { border-collapse: collapse; width: 100%; font-size: 13px; margin-bottom: 2.5rem; }
    th, td { border: 1px solid #bbb; padding: 7px 10px; text-align: left; }
    th { background: #e94e1b; color: #fff; font-weight: bold; }
    tr:nth-child(even) { background: #f9f9f9; }
    @media print {
      body { padding: 0; }
      .no-print { display: none; }
      th { background: #e94e1b !important; color: #fff !important; }
    }
    .no-print { margin-bottom: 1.5rem; text-align: right; }
    .no-print button { background: #e94e1b; color: #fff; border: none; padding: 8px 18px; border-radius: 2rem; font-size: 1rem; cursor: pointer; }
    .no-print button:hover { background: #c43d10; }
  </style>
</head>
<body>
  <div class="no-print">
    <button onclick="window.print()">Imprimir / Exportar PDF</button>
  </div>
  <h2>Relatórios de Reservas - Últimos 6 Meses</h2>
  <?php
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
  ?>
  <table>
    <thead>
      <tr>
        <th>Mês</th>
        <th>Total de Reservas</th>
        <th>Confirmadas</th>
        <th>Canceladas</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($reservas_mes as $row): ?>
        <tr>
          <td><?= htmlspecialchars($row['mes']) ?></td>
          <td><?= $row['total'] ?></td>
          <td><?= $row['confirmadas'] ?></td>
          <td><?= $row['canceladas'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php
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
  ?>
  <table>
    <thead>
      <tr>
        <th>Mês</th>
        <th>Faturamento Estimado (€)</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($faturamento_mes as $row): ?>
        <tr>
          <td><?= htmlspecialchars($row['mes']) ?></td>
          <td><?= number_format($row['estimativa'], 2, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html> 