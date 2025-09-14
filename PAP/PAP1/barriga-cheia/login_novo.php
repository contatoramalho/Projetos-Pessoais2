<?php
// Configuração da base de dados (ajusta conforme necessário)
$host = 'localhost';
$db   = 'i233336_SistemaReservas';
$user = 'i233336';
$pass = 'i233336';
$charset = 'utf8mb4';

session_start();

// Se já está autenticado, vai direto para o dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    // Novo login: verifica na base de dados
    $mysqli = new mysqli($host, $user, $pass, $db);
    if ($mysqli->connect_errno) {
        $error = 'Erro de ligação à base de dados: ' . $mysqli->connect_error;
    } else {
        $stmt = $mysqli->prepare("SELECT * FROM utilizadores WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $userRow = $result->fetch_assoc();
            if ($userRow && ($userRow['senha'] === hash('sha256', $password))) {
                $_SESSION['user_id'] = $userRow['id_utilizador'];
                $_SESSION['user_name'] = $userRow['nome'];
                $_SESSION['user_tipo'] = $userRow['tipo']; // Pode ser Admin, Cliente ou Funcionario
                $_SESSION['user_email'] = $userRow['email'];
                header('Location: index.php');
                exit();
            } else {
                $error = 'E-mail ou senha incorretos';
            }
            $stmt->close();
        } else {
            $error = 'Erro na preparação da query: ' . $mysqli->error;
        }
        $mysqli->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Barriga Cheia</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      background: #fff5f0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-container {
      max-width: 400px;
      margin: auto;
    }
    .login-card {
      border-radius: 1.1rem;
      box-shadow: 0 2px 16px rgba(233,78,27,0.07);
      background: #fff;
      padding: 2.5rem 2rem 2rem 2rem;
      margin-bottom: 2rem;
      overflow: hidden;
      border: 1px solid #fff3e6;
    }
    .login-logo {
      width: 70px;
      height: 70px;
      object-fit: contain;
      border-radius: 50%;
      box-shadow: 0 2px 8px #e94e1b22;
      background: #f8fafc;
      border: 2px solid #e94e1b;
    }
    .btn-primary {
      border-radius: 2rem !important;
      font-weight: 600;
      letter-spacing: .2px;
      background: #e94e1b;
      border-color: #e94e1b;
      transition: background .15s, color .15s, border .15s;
    }
    .btn-primary:hover, .btn-primary:focus {
      background: #c43d10;
      border-color: #c43d10;
    }
    .alert-danger {
      border-radius: 1rem;
      font-size: 1.05rem;
      font-weight: 600;
      letter-spacing: .2px;
      background: #f8d7da;
      color: #842029 !important;
      border: none;
    }
    .form-label {
      font-weight: 600;
      color: #e94e1b;
      letter-spacing: .1px;
    }
    .form-control:focus {
      border-color: #e94e1b;
      box-shadow: 0 0 0 0.2rem #e94e1b22;
    }
    .login-card h2 {
      color: #e94e1b;
      font-weight: 700;
      letter-spacing: .5px;
    }
    .login-card .text-muted a {
      color: #e94e1b;
      text-decoration: underline;
      font-weight: 600;
    }
    .login-card .text-muted a:hover {
      color: #c43d10;
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="login-card shadow-lg">
      <div class="text-center mb-4">
        <img src="assets/img/logo_barriga.png" alt="Logo" class="login-logo">
        <h2 class="mt-3">Barriga Cheia</h2>
        <p class="text-muted">Sistema de Gestão</p>
      </div>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST" autocomplete="off">
        <div class="mb-3">
          <label for="email" class="form-label">E-mail</label>
          <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autofocus>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Senha</label>
          <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Entrar</button>
      </form>
      <div class="text-center mt-3">
        <p class="text-muted">Esqueceu a senha? <a href="#" onclick="alert('Contacte o administrador.');return false;">Recuperar</a></p>
      </div>
    </div>
  </div>
</body>
</html> 