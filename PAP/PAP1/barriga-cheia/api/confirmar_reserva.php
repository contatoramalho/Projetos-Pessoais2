<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

checkAuth();

// Verificar se é funcionário e negar acesso
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');
if ($is_funcionario) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado para funcionários']);
    exit;
}

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id_reserva'])) {
        throw new Exception('ID da reserva não fornecido');
    }
    
    $stmt = $conn->prepare("UPDATE Reservas SET estado = 'Confirmada' WHERE id_reserva = ?");
    $stmt->bind_param('i', $data['id_reserva']);
    $stmt->execute();
    if ($stmt->affected_rows === 0) {
        throw new Exception('Reserva não encontrada');
    }
    $stmt->close();
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} 