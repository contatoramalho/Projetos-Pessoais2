<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

checkAuth();

header('Content-Type: application/json');

try {
    $result = $conn->query("
        SELECT r.*, GROUP_CONCAT(m.numero) as mesas
        FROM Reservas r
        LEFT JOIN reserva_mesa rm ON r.id_reserva = rm.id_reserva
        LEFT JOIN Mesas m ON rm.id_mesa = m.id_mesa
        WHERE r.estado = 'Pendente' 
        AND r.data >= CURDATE()
        GROUP BY r.id_reserva
        ORDER BY r.data, r.hora
    ");
    $reservas = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($reservas);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} 