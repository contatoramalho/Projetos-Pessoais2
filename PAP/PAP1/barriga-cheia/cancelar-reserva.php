<?php
// filepath: d:\xampp\htdocs\PAP\barriga-cheia\cancelar-reserva.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');
checkAuth();

// Verificar se é funcionário e negar acesso
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');
if ($is_funcionario) {
    echo json_encode(['status' => 'ERRO', 'msg' => 'Acesso negado para funcionários']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    // Em vez de DELETE, faz UPDATE do estado
    $stmt = $conn->prepare("UPDATE reservas SET estado = 'Cancelada' WHERE id_reserva = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'OK']);
    } else {
        echo json_encode(['status' => 'ERRO', 'msg' => 'Erro ao cancelar reserva.']);
    }
    $stmt->close();
} else {
    echo json_encode(['status' => 'ERRO', 'msg' => 'Requisição inválida.']);
}