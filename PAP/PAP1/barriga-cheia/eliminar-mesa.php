<?php
// filepath: d:\xampp\htdocs\PAP\barriga-cheia\eliminar-mesa.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');
checkAuth();

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['status' => 'ERRO', 'msg' => 'ID inválido']);
    exit;
}

// Verifica se a mesa está associada a alguma reserva antes de eliminar
$stmt = $conn->prepare("SELECT COUNT(*) FROM reserva_mesa WHERE id_mesa = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();
if ($count > 0) {
    echo json_encode(['status' => 'ERRO', 'msg' => 'Não é possível eliminar mesas ocupadas/reservadas.']);
    exit;
}

// Elimina a mesa
$stmt = $conn->prepare("DELETE FROM mesas WHERE id_mesa = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

echo json_encode(['status' => 'OK']);
exit;