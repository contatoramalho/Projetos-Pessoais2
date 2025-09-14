<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

checkAuth();

try {
    // Buscar dados das reservas
    $result = $conn->query("
        SELECT 
            r.id_reserva,
            c.nome,
            c.telefone,
            c.email,
            c.nif,
            r.data,
            r.hora,
            r.n_pessoas,
            r.estado,
            GROUP_CONCAT(m.numero) as mesas
        FROM Reservas r
        LEFT JOIN clientes c ON r.id_cliente = c.id_cliente
        LEFT JOIN reserva_mesa rm ON r.id_reserva = rm.id_reserva
        LEFT JOIN Mesas m ON rm.id_mesa = m.id_mesa
        WHERE r.data >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY r.id_reserva
        ORDER BY r.data DESC, r.hora DESC
    ");
    $reservas = $result->fetch_all(MYSQLI_ASSOC);
    
    // Criar planilha
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Definir cabeçalhos
    $sheet->setCellValue('A1', 'ID');
    $sheet->setCellValue('B1', 'Nome');
    $sheet->setCellValue('C1', 'Telefone');
    $sheet->setCellValue('D1', 'Email');
    $sheet->setCellValue('E1', 'NIF');
    $sheet->setCellValue('F1', 'Data');
    $sheet->setCellValue('G1', 'Hora');
    $sheet->setCellValue('H1', 'Pessoas');
    $sheet->setCellValue('I1', 'Estado');
    $sheet->setCellValue('J1', 'Mesas');
    
    // Estilizar cabeçalhos
    $headerStyle = [
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
        ],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'E94E1B'],
        ],
    ];
    $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);
    
    // Preencher dados
    $row = 2;
    foreach ($reservas as $reserva) {
        $sheet->setCellValue('A' . $row, $reserva['id_reserva']);
        $sheet->setCellValue('B' . $row, $reserva['nome']);
        $sheet->setCellValue('C' . $row, $reserva['telefone']);
        $sheet->setCellValue('D' . $row, $reserva['email']);
        $sheet->setCellValue('E' . $row, $reserva['nif']);
        $sheet->setCellValue('F' . $row, date('d/m/Y', strtotime($reserva['data'])));
        $sheet->setCellValue('G' . $row, substr($reserva['hora'], 0, 5));
        $sheet->setCellValue('H' . $row, $reserva['n_pessoas']);
        $sheet->setCellValue('I' . $row, $reserva['estado']);
        $sheet->setCellValue('J' . $row, $reserva['mesas']);
        $row++;
    }
    
    // Ajustar largura das colunas
    foreach (range('A', 'J') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Configurar cabeçalhos HTTP
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="reservas_' . date('Y-m-d') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    // Salvar arquivo
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} 