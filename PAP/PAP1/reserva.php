<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome        = $_POST['name'] ?? '';
    $telefone    = $_POST['phone'] ?? '';
    $email       = $_POST['email'] ?? '';
    $n_pessoas   = $_POST['people'] ?? '';
    $data        = $_POST['date'] ?? '';
    $hora        = $_POST['time'] ?? '';
    $evento      = $_POST['event'] ?? '';
    $observacoes = $_POST['menssage'] ?? '';

    if (empty($nome) || empty($email) || empty($n_pessoas) || empty($data) || empty($hora)) {
        echo "<h2 style='color:red;text-align:center;margin-top:50px;'>Preencha todos os campos obrigatórios.</h2>";
        exit;
    }

    switch (strtolower($evento)) {
        case 'casamento':     $evento_db = 'casamentos';    break;
        case 'aniversario':   $evento_db = 'aniversarios';  break;
        case 'batizado':      $evento_db = 'batizados';     break;
        case 'empresa':       $evento_db = 'empresa';       break;
        default:              $evento_db = 'casual';
    }

    $estado = 'em verificação';

    // Procurar ou criar cliente
    $stmtC = $conn->prepare("SELECT id_cliente FROM clientes WHERE email = ? LIMIT 1");
    $stmtC->bind_param('s', $email);
    $stmtC->execute();
    $stmtC->bind_result($id_cliente);
    $stmtC->fetch();
    $stmtC->close();
    if (!$id_cliente) {
        $stmtC = $conn->prepare("INSERT INTO clientes (nome, telefone, email) VALUES (?, ?, ?)");
        $stmtC->bind_param('sss', $nome, $telefone, $email);
        $stmtC->execute();
        $id_cliente = $conn->insert_id;
        $stmtC->close();
    }
    $stmt = $conn->prepare("INSERT INTO reservas (id_cliente, n_pessoas, data, hora, estado, evento, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        echo "<h2>Erro na preparação da query: " . $conn->error . "</h2>";
        exit;
    }
    $stmt->bind_param("iisssss", $id_cliente, $n_pessoas, $data, $hora, $estado, $evento_db, $observacoes);

    if ($stmt->execute()) {
        echo "<h2 style='color:green;text-align:center;margin-top:50px;'>Reserva feita com sucesso, verifique o seu sms!</h2>";
    } else {
        echo "<h2>Erro ao efetuar reserva: " . $stmt->error . "</h2>";
    }
    $stmt->close();
    $conn->close();
} else {
    echo "<h2>Submissão inválida.</h2>";
}
?>