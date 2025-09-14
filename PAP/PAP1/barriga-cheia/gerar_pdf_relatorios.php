<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fpdf.php';

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor(233, 78, 27); // Laranja
$pdf->Cell(0, 12, utf8_decode('Relatórios - Reservas e Faturamento'), 0, 1, 'C');
$pdf->Ln(4);

// Reservas por mês (últimos 6 meses)
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(233, 78, 27);
$pdf->Cell(0, 10, utf8_decode('Reservas nos Últimos 6 Meses'), 0, 1);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0,0,0);
$header1 = ['Mês', 'Total de Reservas', 'Confirmadas', 'Canceladas'];
$widths1 = [40, 50, 40, 40];
for ($i = 0; $i < count($header1); $i++) {
    $pdf->SetFillColor(255, 224, 194);
    $pdf->Cell($widths1[$i], 9, $header1[$i], 1, 0, 'C', true);
}
$pdf->Ln();
$pdf->SetFont('Arial', '', 9);
$result = $conn->query("
  SELECT DATE_FORMAT(data, '%Y-%m') as mes, COUNT(*) as total,
         SUM(CASE WHEN estado = 'Confirmada' THEN 1 ELSE 0 END) as confirmadas,
         SUM(CASE WHEN estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas
  FROM reservas
  WHERE data >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY DATE_FORMAT(data, '%Y-%m')
  ORDER BY mes
");
while ($row = $result->fetch_assoc()) {
    $pdf->Cell($widths1[0], 8, $row['mes'], 1);
    $pdf->Cell($widths1[1], 8, $row['total'], 1);
    $pdf->Cell($widths1[2], 8, $row['confirmadas'], 1);
    $pdf->Cell($widths1[3], 8, $row['canceladas'], 1);
    $pdf->Ln();
}
$pdf->Ln(6);

// Faturamento estimado por mês (últimos 6 meses)
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(233, 78, 27);
$pdf->Cell(0, 10, utf8_decode('Faturamento Estimado'), 0, 1);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0,0,0);
$header2 = ['Mês', 'Faturamento Estimado (€)'];
$widths2 = [40, 60];
for ($i = 0; $i < count($header2); $i++) {
    $pdf->SetFillColor(255, 224, 194);
    $pdf->Cell($widths2[$i], 9, $header2[$i], 1, 0, 'C', true);
}
$pdf->Ln();
$pdf->SetFont('Arial', '', 9);
$result = $conn->query("
  SELECT DATE_FORMAT(data, '%Y-%m') as mes,
         SUM(
           CASE 
             WHEN evento = 'casual' THEN n_pessoas * 40
             WHEN evento = 'aniversarios' THEN n_pessoas * 50
             WHEN evento = 'casamentos' THEN n_pessoas * 350
             WHEN evento = 'batizados' THEN n_pessoas * 300
             WHEN evento = 'empresa' THEN n_pessoas * 60
             ELSE n_pessoas * 40
           END
         ) as estimativa
  FROM reservas
  WHERE data >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    AND estado = 'Confirmada'
  GROUP BY DATE_FORMAT(data, '%Y-%m')
  ORDER BY mes
");
while ($row = $result->fetch_assoc()) {
    $pdf->Cell($widths2[0], 8, $row['mes'], 1);
    $pdf->Cell($widths2[1], 8, number_format($row['estimativa'], 2, ',', '.'), 1);
    $pdf->Ln();
}
$pdf->Output('D', 'relatorios_fpdf.pdf');
exit; 