<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

// Só o utilizador barrigacheia5@gmail.com pode acessar
if (!isset($_SESSION['user_email']) || $_SESSION['user_email'] !== 'barrigacheia5@gmail.com') {
    include 'includes/permissao_negada.php';
    exit;
}

// Adicionar funcionário
$erro = '';
$sucesso = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar_funcionario'])) {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $morada = trim($_POST['morada'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $tipo = 'Funcionario';
    if (!$nome || !$email || !$telefone || !$morada || !$senha) {
        $erro = 'Preencha todos os campos!';
    } else {
        // Verifica duplicidade de email
        $stmt = $conn->prepare("SELECT COUNT(*) FROM utilizadores WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->bind_result($existe);
        $stmt->fetch();
        $stmt->close();
        if ($existe > 0) {
            $erro = 'Já existe um utilizador com este email!';
        } else {
            $senha_encriptada = hash('sha256', $senha);
            $stmt = $conn->prepare("INSERT INTO utilizadores (nome, email, telefone, Morada, senha, tipo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssisss', $nome, $email, $telefone, $morada, $senha_encriptada, $tipo);
            if ($stmt->execute()) {
                $sucesso = 'Funcionário criado com sucesso!';
            } else {
                $erro = 'Erro ao criar funcionário.';
            }
            $stmt->close();
        }
    }
}
// Remover funcionário
if (isset($_GET['remover']) && is_numeric($_GET['remover'])) {
    $id = intval($_GET['remover']);
    $stmt = $conn->prepare("DELETE FROM utilizadores WHERE id_utilizador = ? AND tipo = 'Funcionario'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    header('Location: gestao-funcionarios.php?removido=1');
    exit;
}
// Buscar funcionários
$funcionarios = [];
$result = $conn->query("SELECT * FROM utilizadores WHERE tipo = 'Funcionario' ORDER BY nome");
while ($row = $result->fetch_assoc()) {
    $funcionarios[] = $row;
}
$page_title = 'Gestão de Funcionários';
include 'includes/header.php';
?>
<style>
  .main-content {
    background: #fff5f0 !important;
  }
</style>
<div class="main-content">
  <h2 class="mb-4 text-center fw-bold" style="color:#e94e1b;font-size:2.3rem;letter-spacing:1px;">Gestão de Funcionários</h2>
  <?php if ($erro): ?>
    <div class="alert alert-danger text-center fw-bold mb-3" style="font-size:1.1rem;"> <?= htmlspecialchars($erro) ?> </div>
  <?php endif; ?>
  <?php if ($sucesso): ?>
    <div class="alert alert-success text-center fw-bold mb-3" style="font-size:1.1rem;"> <?= htmlspecialchars($sucesso) ?> </div>
  <?php endif; ?>
  <div class="form-section mb-4">
    <div class="form-section-title"><i class="bi bi-person-plus"></i> Criar Novo Funcionário</div>
    <form method="post">
      <div class="row mb-3">
        <div class="col-md-6 mb-3">
          <label class="form-label">Nome</label>
          <input type="text" name="nome" class="form-control" required>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6 mb-3">
          <label class="form-label">Telefone</label>
          <input type="number" name="telefone" id="telefone" class="form-control" value="<?= htmlspecialchars($telefone) ?>" required title="O telefone deve ter 9 números">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Morada</label>
          <input type="text" name="morada" class="form-control" required>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Senha</label>
        <input type="text" name="senha" class="form-control" required>
      </div>
      <button type="submit" name="criar_funcionario" class="btn btn-primary">Criar Funcionário</button>
    </form>
  </div>
  <div class="form-section">
    <div class="form-section-title"><i class="bi bi-people"></i> Funcionários Atuais</div>
    <div class="table-responsive">
      <table class="table table-striped table-bordered">
        <thead>
          <tr>
            <th>Nome</th>
            <th>Email</th>
            <th>Telefone</th>
            <th>Morada</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($funcionarios as $f): ?>
            <tr>
              <td><?= htmlspecialchars($f['nome']) ?></td>
              <td><?= htmlspecialchars($f['email']) ?></td>
              <td><?= htmlspecialchars($f['telefone']) ?></td>
              <td><?= htmlspecialchars($f['Morada']) ?></td>
              <td>
                <a href="gestao-funcionarios.php?remover=<?= $f['id_utilizador'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Tem a certeza que deseja remover este funcionário?');">
                  <i class="bi bi-trash"></i> Remover
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
    document.getElementById("telefone").addEventListener("input", function () {
      if (this.value.length > 9) {
        this.value = this.value.slice(0, 9);
      }
    });
</script>
</body>
</html> 