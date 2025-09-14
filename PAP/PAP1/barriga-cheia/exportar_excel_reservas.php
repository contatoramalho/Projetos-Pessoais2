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
header('Content-Disposition: attachment; filename=reservas.xls');

echo '<html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1" style="border-collapse:collapse; font-family:Arial; font-size:12px;">';
echo '<tr style="background:#e94e1b; color:#fff; font-weight:bold;">';
echo '<th>ID</th><th>Nome</th><th>Telefone</th><th>Email</th><th>Data</th><th>Hora</th><th>Pessoas</th><th>Evento</th><th>Estado</th>';
echo '</tr>';

$sql = "SELECT r.*, c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email 
        FROM reservas r 
        LEFT JOIN clientes c ON r.id_cliente = c.id_cliente 
        ORDER BY r.data DESC, r.hora DESC";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo '<tr>';
    echo '<td>' . $row['id_reserva'] . '</td>';
    echo '<td>' . htmlspecialchars($row['cliente_nome']) . '</td>';
    echo '<td>' . htmlspecialchars($row['cliente_telefone']) . '</td>';
    echo '<td>' . htmlspecialchars($row['cliente_email']) . '</td>';
    echo '<td>' . date('d/m/Y', strtotime($row['data'])) . '</td>';
    echo '<td>' . substr($row['hora'], 0, 5) . '</td>';
    echo '<td>' . $row['n_pessoas'] . '</td>';
    echo '<td>' . ucfirst($row['evento']) . '</td>';
    echo '<td>' . $row['estado'] . '</td>';
    echo '</tr>';
}
echo '</table></body></html>';
exit; 