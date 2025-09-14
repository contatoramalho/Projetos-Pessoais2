<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fpdf.php';

// Buscar mesas
$sql = "SELECT * FROM mesas ORDER BY numero";
$result = $conn->query($sql);

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor(233, 78, 27); // Laranja
$pdf->Cell(0, 12, 'Lista de Mesas', 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0,0,0);
// Cabeçalhos
$header = ['ID', 'Número', 'Capacidade'];
$widths = [15, 40, 40];
for ($i = 0; $i < count($header); $i++) {
    $pdf->SetFillColor(255, 224, 194); // Laranja claro
    $pdf->Cell($widths[$i], 9, $header[$i], 1, 0, 'C', true);
}
$pdf->Ln();
$pdf->SetFont('Arial', '', 9);
while ($row = $result->fetch_assoc()) {
    $pdf->Cell($widths[0], 8, $row['id_mesa'], 1);
    $pdf->Cell($widths[1], 8, utf8_decode($row['numero']), 1);
    $pdf->Cell($widths[2], 8, $row['capacidade'], 1);
    $pdf->Ln();
}
$pdf->Output('D', 'mesas_fpdf.pdf');
exit; 