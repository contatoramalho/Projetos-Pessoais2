<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Verificar se é funcionário
session_start();
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');

$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-t');

// Buscar reservas agrupadas por dia - Dados limitados para funcionários
if ($is_funcionario) {
    $stmt = $conn->prepare('
      SELECT r.data, r.hora, c.nome as cliente_nome, r.n_pessoas, r.evento
      FROM reservas r
      LEFT JOIN clientes c ON r.id_cliente = c.id_cliente
      WHERE r.data BETWEEN ? AND ?
      ORDER BY r.data, r.hora
    ');
} else {
    $stmt = $conn->prepare('
      SELECT r.data, r.id_reserva, r.hora, c.nome as cliente_nome, r.n_pessoas, r.evento
      FROM reservas r
      LEFT JOIN clientes c ON r.id_cliente = c.id_cliente
      WHERE r.data BETWEEN ? AND ?
      ORDER BY r.data, r.hora
    ');
}
$stmt->bind_param('ss', $start, $end);
$stmt->execute();
$result = $stmt->get_result();
$reservas = $result->fetch_all(MYSQLI_ASSOC);

// Agrupar por dia
$por_dia = [];
foreach ($reservas as $r) {
  $dia = $r['data'];
  if (!isset($por_dia[$dia])) $por_dia[$dia] = [];
  $por_dia[$dia][] = $r;
}

// Formatar para o calendário
$eventos = [];
foreach ($por_dia as $data => $reservas) {
  $eventos[] = [
    'data' => $data,
    'reservas' => $reservas
  ];
}
echo json_encode($eventos); 