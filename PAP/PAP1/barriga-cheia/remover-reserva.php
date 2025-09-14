<?php
// Importa configurações, autenticação e ligação à base de dados
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

// Define o tipo de resposta como JSON
header('Content-Type: application/json; charset=utf-8');

// Garante que o utilizador está autenticado
checkAuth();

// Verificar se é funcionário e negar acesso
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');
if ($is_funcionario) {
    echo json_encode(['status' => 'ERRO', 'msg' => 'Acesso negado para funcionários']);
    exit;
}

// Obtém o ID da reserva a remover (garante que é inteiro)
$id = intval($_POST['id'] ?? 0);

if ($id > 0) {
    // Remove primeiro todas as ligações da reserva às mesas (evita dados órfãos)
    $stmt = $conn->prepare("DELETE FROM reserva_mesa WHERE id_reserva = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    // Remove a reserva da tabela principal
    $stmt = $conn->prepare("DELETE FROM reservas WHERE id_reserva = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    // Responde com sucesso em JSON
    echo json_encode(['status' => 'OK']);
} else {
    // Se o ID for inválido, responde com erro em JSON
    echo json_encode(['status' => 'ERRO', 'msg' => 'ID inválido']);
}