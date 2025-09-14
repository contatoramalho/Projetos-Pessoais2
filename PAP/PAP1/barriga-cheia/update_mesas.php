<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

checkAuth();

try {
    // Adicionar colunas de posição
    $conn->query("ALTER TABLE Mesas ADD COLUMN IF NOT EXISTS posicao_x INT DEFAULT 0");
    $conn->query("ALTER TABLE Mesas ADD COLUMN IF NOT EXISTS posicao_y INT DEFAULT 0");
    
    // Atualizar posições das mesas
    $posicoes = [
        // Primeira linha
        ['numero' => 1, 'x' => 50, 'y' => 50],
        ['numero' => 2, 'x' => 150, 'y' => 50],
        ['numero' => 3, 'x' => 250, 'y' => 50],
        ['numero' => 4, 'x' => 350, 'y' => 50],
        ['numero' => 5, 'x' => 450, 'y' => 50],
        
        // Segunda linha
        ['numero' => 6, 'x' => 50, 'y' => 150],
        ['numero' => 7, 'x' => 150, 'y' => 150],
        ['numero' => 8, 'x' => 250, 'y' => 150],
        ['numero' => 9, 'x' => 350, 'y' => 150],
        ['numero' => 10, 'x' => 450, 'y' => 150],
        
        // Terceira linha
        ['numero' => 11, 'x' => 50, 'y' => 250],
        ['numero' => 12, 'x' => 150, 'y' => 250],
        ['numero' => 13, 'x' => 250, 'y' => 250],
        ['numero' => 14, 'x' => 350, 'y' => 250],
        ['numero' => 15, 'x' => 450, 'y' => 250]
    ];
    
    $stmt = $conn->prepare("UPDATE Mesas SET posicao_x = ?, posicao_y = ? WHERE numero = ?");
    
    foreach ($posicoes as $pos) {
        $stmt->bind_param('iii', $pos['x'], $pos['y'], $pos['numero']);
        $stmt->execute();
    }
    $stmt->close();
    
    echo "Atualização concluída com sucesso!";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
} 