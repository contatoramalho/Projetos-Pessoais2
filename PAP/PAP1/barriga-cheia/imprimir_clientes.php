<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
?><!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Imprimir/Exportar PDF - Clientes</title>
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
  <h2>Lista de Clientes</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>Telefone</th>
        <th>Email</th>
        <th>NIF</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $sql = "SELECT * FROM clientes ORDER BY nome";
      $result = $conn->query($sql);
      while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id_cliente'] ?></td>
          <td><?= htmlspecialchars($row['nome']) ?></td>
          <td><?= htmlspecialchars($row['telefone']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['nif']) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</body>
</html> 