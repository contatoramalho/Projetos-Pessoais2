<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "i233336";
$password = "i233336";
$dbname = "i233336_SistemaReservas";

// Criar conexão
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Erro de ligação à base de dados: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Função para verificar conflito de eventos especiais
function conflitoEventoEspecial($conn, $data, $hora_inicio, $n_evento, $id_reserva_atual = null) {
    // Primeiro, verificar se já existe algum evento especial neste dia
    $sql = "SELECT evento FROM reservas WHERE data = ? AND evento IN ('casamentos', 'batizados', 'aniversarios', 'empresa') AND estado IN ('Pendente','Confirmada','em verificação')";
    if ($id_reserva_atual) {
        $sql .= " AND id_reserva != ?";
    }
    
    $stmt = $conn->prepare($sql);
    if ($id_reserva_atual) {
        $stmt->bind_param('si', $data, $id_reserva_atual);
    } else {
        $stmt->bind_param('s', $data);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Se já existe algum evento especial (casamento, batizado, aniversário ou empresa)
    while ($row = $result->fetch_assoc()) {
        if (in_array($row['evento'], ['casamentos', 'batizados', 'aniversarios', 'empresa'])) {
            return true; // Bloqueia qualquer nova reserva
        }
    }
    
    // Se estamos tentando adicionar um evento especial
    if ($n_evento !== 'casual') {
        // Verificar se já existe qualquer reserva neste dia
        $sql = "SELECT COUNT(*) as total FROM reservas WHERE data = ? AND estado IN ('Pendente','Confirmada','em verificação')";
        if ($id_reserva_atual) {
            $sql .= " AND id_reserva != ?";
        }
        
        $stmt = $conn->prepare($sql);
        if ($id_reserva_atual) {
            $stmt->bind_param('si', $data, $id_reserva_atual);
        } else {
            $stmt->bind_param('s', $data);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        // Se já existe alguma reserva, não permite adicionar evento especial
        if ($row['total'] > 0) {
            return true;
        }
    }
    
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $email = $_POST['email'] ?? '';
    $n_pessoas = $_POST['n_pessoas'] ?? '';
    $data = $_POST['data'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $evento = $_POST['evento'] ?? '';
    $observacoes = $_POST['observacoes'] ?? '';
    $estado = 'Pendente';
    $nif = isset($_POST['nif']) ? intval($_POST['nif']) : 0;

    if (empty($nome) || empty($email) || empty($n_pessoas) || empty($data) || empty($hora)) {
        http_response_code(400);
        echo "<h2 style='color:red;text-align:center;margin-top:50px;'>Preencha todos os campos obrigatórios.</h2>";
        exit;
    }
    if ($n_pessoas < 1 || $n_pessoas > 276) {
        http_response_code(400);
        echo "<h2 style='color:red;text-align:center;margin-top:50px;'>O número de pessoas deve ser entre 1 e 276.</h2>";
        exit;
    }

    // Garantir que o evento é válido
    $eventos_validos = ['casual','batizados','aniversarios','empresa','casamentos'];
    $evento_db = in_array($evento, $eventos_validos) ? $evento : 'casual';

    // Converter data para formato MySQL (YYYY-MM-DD)
    $data_mysql = '';
    if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $data, $matches)) {
        $data_mysql = $matches[3] . '-' . str_pad($matches[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($matches[1], 2, '0', STR_PAD_LEFT);
    } else {
        $data_mysql = $data; // Assumir que já está no formato correto
    }

    // Verificar se a tabela clientes existe
    $result = $conn->query("SHOW TABLES LIKE 'clientes'");
    $tem_tabela_clientes = $result->num_rows > 0;

    if ($tem_tabela_clientes) {
        // ESTRUTURA NOVA: Tabela clientes separada
        
        // Procurar cliente existente
        $stmtC = $conn->prepare("SELECT id_cliente, nif FROM clientes WHERE email = ? LIMIT 1");
        if (!$stmtC) {
            die("Erro na preparação do SELECT cliente: " . $conn->error);
        }
        $stmtC->bind_param('s', $email);
        $stmtC->execute();
        $resultC = $stmtC->get_result();
        
        if ($rowC = $resultC->fetch_assoc()) {
            // Cliente já existe
            $id_cliente = $rowC['id_cliente'];
            // Atualizar NIF se estiver diferente e o novo NIF não estiver vazio
            if (!empty($nif) && $nif !== $rowC['nif']) {
                $stmtUpdate = $conn->prepare("UPDATE clientes SET nif = ? WHERE id_cliente = ?");
                $stmtUpdate->bind_param('si', $nif, $id_cliente);
                $stmtUpdate->execute();
                $stmtUpdate->close();
            }
        } else {
            // Criar novo cliente
            $stmtC->close();
            $stmtC = $conn->prepare("INSERT INTO clientes (nome, telefone, email, nif) VALUES (?, ?, ?, ?)");
            if (!$stmtC) {
                die("Erro na preparação do INSERT cliente: " . $conn->error);
            }
            $stmtC->bind_param('ssss', $nome, $telefone, $email, $nif);
            if (!$stmtC->execute()) {
                die("Erro ao criar cliente: " . $stmtC->error);
            }
            $id_cliente = $conn->insert_id;
        }
        $stmtC->close();

        // Verificar se o id_cliente foi obtido corretamente
        if (empty($id_cliente) || !is_numeric($id_cliente) || $id_cliente <= 0) {
            die("Erro: id_cliente não foi definido corretamente! Valor: " . var_export($id_cliente, true));
        }

        // Dentro do processamento da reserva, antes de inserir:
        if (conflitoEventoEspecial($conn, $data, $hora, $evento)) {
            die('Não é possível fazer esta reserva. Se já existe um evento especial (casamento, batizado, aniversário ou empresa) neste dia, não podem ser feitas mais reservas. Se está a tentar fazer um evento especial, não pode haver outras reservas neste dia.');
        }

        // Inserir reserva (estrutura nova)
        $stmt = $conn->prepare("INSERT INTO reservas (id_cliente, n_pessoas, data, hora, nif, estado, evento, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            die("<h2 style='color:red;text-align:center;margin-top:50px;'>Erro na preparação do INSERT reserva: " . $conn->error . "</h2>");
        }
        $stmt->bind_param("iississs", $id_cliente, $n_pessoas, $data_mysql, $hora, $nif, $estado, $evento_db, $observacoes);
        
        if ($stmt->execute()) {
            $id_reserva = $conn->insert_id;
            header('Location: index.php?reserva_sucesso=1');
            exit;
        } else {
            die("<h2 style='color:red;text-align:center;margin-top:50px;'>Erro ao inserir reserva: " . $stmt->error . "</h2>");
        }
        $stmt->close();
        
    } else {
        // ESTRUTURA ANTIGA: Campos diretamente na tabela reservas
        
        // Converter telefone para inteiro se necessário
        $telefone_int = intval($telefone);
        
        // Inserir reserva (estrutura antiga)
        $stmt = $conn->prepare("INSERT INTO reservas (nome, telefone, email, nif, n_pessoas, data, hora, estado, evento, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            die("<h2 style='color:red;text-align:center;margin-top:50px;'>Erro na preparação do INSERT reserva: " . $conn->error . "</h2>");
        }
        $stmt->bind_param("sssisissss", $nome, $telefone_int, $email, $nif, $n_pessoas, $data_mysql, $hora, $estado, $evento_db, $observacoes);
        
        if ($stmt->execute()) {
            $id_reserva = $conn->insert_id;
            header('Location: index.php?reserva_sucesso=1');
            exit;
        } else {
            die("<h2 style='color:red;text-align:center;margin-top:50px;'>Erro ao inserir reserva: " . $stmt->error . "</h2>");
        }
        $stmt->close();
    }
    
    $conn->close();
} else {
    http_response_code(405);
    echo "<h2>Submissão inválida.</h2>";
}
?>