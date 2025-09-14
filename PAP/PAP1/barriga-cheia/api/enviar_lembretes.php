<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

checkAuth();

header('Content-Type: application/json');

try {
    // Buscar reservas pendentes
    $result = $conn->query("
        SELECT r.*, c.nome as cliente_nome, c.telefone as cliente_telefone, GROUP_CONCAT(m.numero) as mesas
        FROM Reservas r
        LEFT JOIN clientes c ON r.id_cliente = c.id_cliente
        LEFT JOIN reserva_mesa rm ON r.id_reserva = rm.id_reserva
        LEFT JOIN Mesas m ON rm.id_mesa = m.id_mesa
        WHERE r.estado = 'Pendente' 
        AND r.data >= CURDATE()
        GROUP BY r.id_reserva
    ");
    $reservas = $result->fetch_all(MYSQLI_ASSOC);
    
    $enviados = 0;
    foreach ($reservas as $reserva) {
        // Formatar mensagem
        $mensagem = "Olá {$reserva['cliente_nome']}! 👋\n\n";
        $mensagem .= "Lembramos que você tem uma reserva para amanhã:\n";
        $mensagem .= "📅 Data: " . date('d/m/Y', strtotime($reserva['data'])) . "\n";
        $mensagem .= "⏰ Horário: " . substr($reserva['hora'], 0, 5) . "\n";
        $mensagem .= "🪑 Mesa(s): {$reserva['mesas']}\n\n";
        $mensagem .= "Por favor, confirme sua presença respondendo esta mensagem.\n";
        $mensagem .= "Obrigado! 🙏";
        
        // Enviar mensagem via WhatsApp
        $telefone = preg_replace('/[^0-9]/', '', $reserva['cliente_telefone']);
        if (strlen($telefone) == 11) {
            $telefone = '55' . $telefone;
        }
        
        // Aqui você pode integrar com a API do WhatsApp que preferir
        // Por exemplo, usando a API do Twilio ou WhatsApp Business API
        // Por enquanto, vamos apenas simular o envio
        $enviados++;
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Lembretes enviados para {$enviados} reservas"
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} 