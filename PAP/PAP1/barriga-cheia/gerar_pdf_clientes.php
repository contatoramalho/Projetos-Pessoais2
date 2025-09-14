<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fpdf.php';

// Buscar clientes
$sql = "SELECT * FROM clientes ORDER BY nome";
$result = $conn->query($sql);

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor(233, 78, 27); // Laranja
$pdf->Cell(0, 12, 'Lista de Clientes', 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0,0,0);
// Cabeçalhos
$header = ['ID', 'Nome', 'Telefone', 'Email', 'NIF'];
$widths = [15, 60, 35, 80, 35];
for ($i = 0; $i < count($header); $i++) {
    $pdf->SetFillColor(255, 224, 194); // Laranja claro
    $pdf->Cell($widths[$i], 9, $header[$i], 1, 0, 'C', true);
}
$pdf->Ln();
$pdf->SetFont('Arial', '', 9);
while ($row = $result->fetch_assoc()) {
    $pdf->Cell($widths[0], 8, $row['id_cliente'], 1);
    $pdf->Cell($widths[1], 8, utf8_decode($row['nome']), 1);
    $pdf->Cell($widths[2], 8, $row['telefone'], 1);
    $pdf->Cell($widths[3], 8, utf8_decode($row['email']), 1);
    $pdf->Cell($widths[4], 8, $row['nif'], 1);
    $pdf->Ln();
}
$pdf->Output('D', 'clientes_fpdf.pdf');
exit; 