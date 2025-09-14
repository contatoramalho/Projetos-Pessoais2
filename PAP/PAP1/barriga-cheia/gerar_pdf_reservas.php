<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once '../vendor/autoload.php'; // Caminho para o autoload do composer

use Dompdf\Dompdf;
use Dompdf\Options;

// Buscar reservas
$sql = "SELECT r.*, c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email 
        FROM reservas r 
        LEFT JOIN clientes c ON r.id_cliente = c.id_cliente 
        ORDER BY r.data DESC, r.hora DESC";
$result = $conn->query($sql);

// Montar HTML da tabela
$html = '<h2 style="text-align:center;">Gestão de Reservas</h2>
<table border="1" cellpadding="5" cellspacing="0" width="100%" style="font-size:12px;">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Telefone</th>
            <th>Email</th>
            <th>Data</th>
            <th>Hora</th>
            <th>Pessoas</th>
            <th>Evento</th>
            <th>Estado</th>
        </tr>
    </thead>
    <tbody>';
while ($row = $result->fetch_assoc()) {
    $html .= '<tr>
        <td>' . $row['id_reserva'] . '</td>
        <td>' . htmlspecialchars($row['cliente_nome']) . '</td>
        <td>' . htmlspecialchars($row['cliente_telefone']) . '</td>
        <td>' . htmlspecialchars($row['cliente_email']) . '</td>
        <td>' . date('d/m/Y', strtotime($row['data'])) . '</td>
        <td>' . substr($row['hora'], 0, 5) . '</td>
        <td>' . $row['n_pessoas'] . '</td>
        <td>' . ucfirst($row['evento']) . '</td>
        <td>' . $row['estado'] . '</td>
    </tr>';
}
$html .= '</tbody></table>';

// Gerar PDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('reservas.pdf', ['Attachment' => 1]);
exit; 