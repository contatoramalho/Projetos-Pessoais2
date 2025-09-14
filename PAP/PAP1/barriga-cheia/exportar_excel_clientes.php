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

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename=clientes.xls');

echo '<html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1" style="border-collapse:collapse; font-family:Arial; font-size:12px;">';
echo '<tr style="background:#e94e1b; color:#fff; font-weight:bold;">';
echo '<th>ID</th><th>Nome</th><th>Telefone</th><th>Email</th><th>NIF</th>';
echo '</tr>';

$sql = "SELECT * FROM clientes ORDER BY nome";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo '<tr>';
    echo '<td>' . $row['id_cliente'] . '</td>';
    echo '<td>' . htmlspecialchars($row['nome']) . '</td>';
    echo '<td>' . htmlspecialchars($row['telefone']) . '</td>';
    echo '<td>' . htmlspecialchars($row['email']) . '</td>';
    echo '<td>' . htmlspecialchars($row['nif']) . '</td>';
    echo '</tr>';
}
echo '</table></body></html>';
exit; 