<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login_novo.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT nome, email, tipo FROM utilizadores WHERE id_utilizador = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($nome, $email, $tipo);
$stmt->fetch();
$stmt->close();
$page_title = 'Ver Perfil';
include 'includes/header.php';
?>
<style>
  body, .main-content {
    background: #fff5f0 !important;
  }
  .perfil-view-section {
    max-width: 420px;
    margin: 40px auto 0 auto;
    background: #fff;
    border-radius: 1.1rem;
    box-shadow: 0 2px 16px #e94e1b11;
    padding: 2.2rem 2.2rem 1.5rem 2.2rem;
    border: 1.5px solid #ffe0c2;
  }
  .perfil-view-section .perfil-label {
    font-weight: 600;
    color: #e94e1b;
    margin-bottom: .3rem;
    margin-top: 1.1rem;
  }
  .perfil-view-section .perfil-value {
    font-size: 1.08rem;
    color: #222;
    background: #f5f5f5;
    border-radius: .5rem;
    padding: .7rem 1.1rem;
    margin-bottom: .5rem;
    font-weight: 500;
    letter-spacing: .1px;
  }
</style>
<div class="main-content">
  <h2 class="mb-4 text-center fw-bold" style="color:#e94e1b;font-size:2.3rem;letter-spacing:1px;">Ver Perfil</h2>
  <div class="perfil-view-section mb-4">
    <div class="perfil-label">Nome</div>
    <div class="perfil-value"><?= htmlspecialchars($nome) ?></div>
    <div class="perfil-label">Email</div>
    <div class="perfil-value"><?= htmlspecialchars($email) ?></div>
    <div class="perfil-label">Tipo de Utilizador</div>
    <div class="perfil-value"><?= htmlspecialchars($tipo) ?></div>
  </div>
</div>
</body>
</html> 