<?php
// filepath: d:\xampp\htdocs\PAP\barriga-cheia\adicionar-mesa.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');
checkAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero = intval($_POST['numero'] ?? 0);
    $capacidade = intval($_POST['capacidade'] ?? 0);

    if ($numero > 0 && $capacidade > 0) {
        $stmt = $conn->prepare("INSERT INTO mesas (numero, capacidade) VALUES (?, ?)");
        $stmt->bind_param('ii', $numero, $capacidade);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'OK']);
            $stmt->close();
            exit;
        } else {
            $erro = "Erro ao adicionar mesa!";
        }
        $stmt->close();
    } else {
        $erro = "Preencha todos os campos corretamente!";
    }
} else {
    $erro = "Método inválido!";
}

echo json_encode(['status' => 'ERRO', 'msg' => $erro]);
exit;