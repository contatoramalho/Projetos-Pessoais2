<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

// Verificar se é funcionário e negar acesso
session_start();
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');
if ($is_funcionario) {
    header('Location: index.php');
    exit;
}
?><!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Imprimir/Exportar PDF - Gestão de Reservas</title>
  <style>
    body { font-family: Arial, sans-serif; background: #fff; margin: 0; padding: 2rem; }
    h2 { text-align: center; color: #e94e1b; margin-bottom: 2rem; }
    table { border-collapse: collapse; width: 100%; font-size: 13px; }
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
  <h2>Gestão de Reservas</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>Telefone</th>
        <th>Email</th>
        <th>Data</th>
        <th>Hora</th>
        <th>Pessoas</th>
        <th>Evento</th>
        <th>Estado</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $sql = "SELECT r.*, c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email 
              FROM reservas r 
              LEFT JOIN clientes c ON r.id_cliente = c.id_cliente 
              ORDER BY r.data DESC, r.hora DESC";
      $result = $conn->query($sql);
      while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id_reserva'] ?></td>
          <td><?= htmlspecialchars($row['cliente_nome']) ?></td>
          <td><?= htmlspecialchars($row['cliente_telefone']) ?></td>
          <td><?= htmlspecialchars($row['cliente_email']) ?></td>
          <td><?= date('d/m/Y', strtotime($row['data'])) ?></td>
          <td><?= substr($row['hora'], 0, 5) ?></td>
          <td><?= $row['n_pessoas'] ?></td>
          <td><?= ucfirst($row['evento']) ?></td>
          <td><?= $row['estado'] ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</body>
</html> 