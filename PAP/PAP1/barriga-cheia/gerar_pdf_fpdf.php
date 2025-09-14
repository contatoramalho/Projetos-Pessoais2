<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fpdf.php';

// Buscar reservas
$sql = "SELECT r.*, c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email 
        FROM reservas r 
        LEFT JOIN clientes c ON r.id_cliente = c.id_cliente 
        ORDER BY r.data DESC, r.hora DESC";
$result = $conn->query($sql);

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor(233, 78, 27); // Laranja
$pdf->Cell(0, 12, 'Gestao de Reservas', 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0,0,0);
// Cabeçalhos
$header = ['ID', 'Nome', 'Telefone', 'Email', 'Data', 'Hora', 'Pessoas', 'Evento', 'Estado'];
$widths = [15, 45, 30, 55, 22, 18, 20, 30, 25];
for ($i = 0; $i < count($header); $i++) {
    $pdf->SetFillColor(255, 224, 194); // Laranja claro
    $pdf->Cell($widths[$i], 9, $header[$i], 1, 0, 'C', true);
}
$pdf->Ln();
$pdf->SetFont('Arial', '', 9);
while ($row = $result->fetch_assoc()) {
    $pdf->Cell($widths[0], 8, $row['id_reserva'], 1);
    $pdf->Cell($widths[1], 8, utf8_decode($row['cliente_nome']), 1);
    $pdf->Cell($widths[2], 8, $row['cliente_telefone'], 1);
    $pdf->Cell($widths[3], 8, utf8_decode($row['cliente_email']), 1);
    $pdf->Cell($widths[4], 8, date('d/m/Y', strtotime($row['data'])), 1);
    $pdf->Cell($widths[5], 8, substr($row['hora'], 0, 5), 1);
    $pdf->Cell($widths[6], 8, $row['n_pessoas'], 1);
    $pdf->Cell($widths[7], 8, utf8_decode(ucfirst($row['evento'])), 1);
    $pdf->Cell($widths[8], 8, utf8_decode($row['estado']), 1);
    $pdf->Ln();
}
$pdf->Output('D', 'reservas_fpdf.pdf');
exit; 