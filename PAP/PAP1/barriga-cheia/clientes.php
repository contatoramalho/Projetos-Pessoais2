<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
checkFuncionarioPermissao(['index.php']);

// Definir se é funcionário
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');

// Transferência de mesa (POST) - TEM DE VIR ANTES DE QUALQUER OUTPUT!
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cliente_id'], $_POST['nova_mesa'])) {
    $id_reserva = intval($_POST['cliente_id']);
    $novas_mesas = array_map('intval', $_POST['nova_mesa']);

    // Remove mesas antigas da reserva para hoje
    $stmt = $conn->prepare("DELETE FROM reserva_mesa WHERE id_reserva = ? AND data = CURDATE()");
    $stmt->bind_param('i', $id_reserva);
    $stmt->execute();

    // Adiciona as novas mesas à reserva para hoje
    $stmt = $conn->prepare("INSERT INTO reserva_mesa (id_reserva, id_mesa, data) VALUES (?, ?, CURDATE())");
    foreach ($novas_mesas as $id_mesa) {
        $stmt->bind_param('ii', $id_reserva, $id_mesa);
        $stmt->execute();
    }

    // Redireciona para evitar reenvio do formulário
    header("Location: clientes.php?transfer=ok");
    exit;
}

// MIGRAÇÃO AUTOMÁTICA: Associar reservas antigas ao cliente correto
// (Removido porque já não faz sentido no modelo atual)

// Processar remoção de cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_cliente'])) {
    $id_cliente = intval($_POST['eliminar_cliente']);
    
    // Verificar se há reservas futuras
    $stmt = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE id_cliente = ? AND data >= CURDATE()");
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $stmt->bind_result($tem_futuras);
    $stmt->fetch();
    $stmt->close();
    
    // Se for AJAX, sempre permitir a eliminação (o JavaScript já faz a confirmação)
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        // Remover reservas e associações do cliente
        $conn->query("DELETE FROM reserva_mesa WHERE id_reserva IN (SELECT id_reserva FROM reservas WHERE id_cliente = $id_cliente)");
        $conn->query("DELETE FROM reservas WHERE id_cliente = $id_cliente");
        $conn->query("DELETE FROM clientes WHERE id_cliente = $id_cliente");
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Para requisições não-AJAX, verificar reservas futuras
    if ($tem_futuras > 0) {
        header('Location: clientes.php?erro=nao_pode_excluir');
        exit;
    }
    
    // Remover reservas e associações do cliente
    $conn->query("DELETE FROM reserva_mesa WHERE id_reserva IN (SELECT id_reserva FROM reservas WHERE id_cliente = $id_cliente)");
    $conn->query("DELETE FROM reservas WHERE id_cliente = $id_cliente");
    $conn->query("DELETE FROM clientes WHERE id_cliente = $id_cliente");
    
    header('Location: clientes.php?removido=1');
    exit;
}

checkAuth();

$page_title = 'Clientes';
include 'includes/header.php';

// Buscar todos os clientes - Dados limitados para funcionários

$pesquisa = $_GET['pesquisa'] ?? '';
if ($pesquisa) {
  if ($is_funcionario) {
    // Funcionários só podem pesquisar por nome
    $stmt = $conn->prepare("SELECT id_cliente, nome, (SELECT COUNT(*) FROM reservas WHERE id_cliente = clientes.id_cliente) as total_reservas FROM clientes WHERE nome LIKE ? ORDER BY nome");
    $pesq = "%$pesquisa%";
    $stmt->bind_param('s', $pesq);
  } else {
    $stmt = $conn->prepare("SELECT *, (SELECT COUNT(*) FROM reservas WHERE id_cliente = clientes.id_cliente) as total_reservas FROM clientes WHERE nome LIKE ? OR telefone LIKE ? OR email LIKE ? OR nif LIKE ? ORDER BY nome");
    $pesq = "%$pesquisa%";
    $stmt->bind_param('ssss', $pesq, $pesq, $pesq, $pesq);
  }
  $stmt->execute();
  $result = $stmt->get_result();
  $clientes = $result->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
} else {
  if ($is_funcionario) {
    $result = $conn->query("SELECT id_cliente, nome, (SELECT COUNT(*) FROM reservas WHERE id_cliente = clientes.id_cliente) as total_reservas FROM clientes ORDER BY nome");
  } else {
    $result = $conn->query("SELECT *, (SELECT COUNT(*) FROM reservas WHERE id_cliente = clientes.id_cliente) as total_reservas FROM clientes ORDER BY nome");
  }
  $clientes = $result->fetch_all(MYSQLI_ASSOC);
}

// Total de clientes
$total_clientes = count($clientes);

// NOVO: Resumo rápido
// Total de clientes já existe: $total_clientes
// Clientes VIP (10+ reservas)
$vip_count = 0;
$novos_count = 0;
$recentes_count = 0;
$hoje = date('Y-m-d');
$um_mes_atras = date('Y-m-d', strtotime('-30 days'));
foreach ($clientes as $cli) {
  if ($cli['total_reservas'] >= 10) $vip_count++;
  // Considera novo se criado nos últimos 30 dias (precisa de campo data_criacao, se não houver, ignora)
  if (isset($cli['data_criacao']) && $cli['data_criacao'] >= $um_mes_atras) $novos_count++;
  // Cliente com reserva nos últimos 30 dias
  $stmt = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE id_cliente = ? AND data >= ?");
  $stmt->bind_param('is', $cli['id_cliente'], $um_mes_atras);
  $stmt->execute();
  $stmt->bind_result($recentes);
  $stmt->fetch();
  $stmt->close();
  if ($recentes > 0) $recentes_count++;
}

// Antes de inserir ou atualizar cliente, verificar duplicados
function existeDuplicadoCliente($conn, $nif, $telefone, $email, $id_cliente = null) {
  $sql = "SELECT id_cliente FROM clientes WHERE (nif = ? OR telefone = ? OR email = ?)";
  $params = [$nif, $telefone, $email];
  $types = 'sss';
  if ($id_cliente) {
    $sql .= " AND id_cliente != ?";
    $params[] = $id_cliente;
    $types .= 'i';
  }
  $stmt = $conn->prepare($sql);
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $stmt->store_result();
  $existe = $stmt->num_rows > 0;
  $stmt->close();
  return $existe;
}

// Exemplo de uso na criação de cliente (adapta conforme o teu fluxo):
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_cliente'])) {
  $nif = trim($_POST['nif'] ?? '');
  $telefone = trim($_POST['telefone'] ?? '');
  $email = trim($_POST['email'] ?? '');
  if (existeDuplicadoCliente($conn, $nif, $telefone, $email)) {
    echo '<div class="alert alert-danger">Já existe um cliente com este NIF, telefone ou email.</div>';
  } else {
    // ... código para inserir cliente ...
  }
}
// Exemplo de uso na edição de cliente (adapta conforme o teu fluxo):
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_cliente'])) {
  $id_cliente = intval($_POST['id_cliente']);
  $nif = trim($_POST['nif'] ?? '');
  $telefone = trim($_POST['telefone'] ?? '');
  $email = trim($_POST['email'] ?? '');
  if (existeDuplicadoCliente($conn, $nif, $telefone, $email, $id_cliente)) {
    echo '<div class="alert alert-danger">Já existe outro cliente com este NIF, telefone ou email.</div>';
  } else {
    // ... código para atualizar cliente ...
  }
}

// Obter mesas disponíveis para hoje
$result = $conn->query("
  SELECT m.* FROM mesas m
  LEFT JOIN reserva_mesa rm ON m.id_mesa = rm.id_mesa AND rm.data = CURDATE()
  WHERE rm.id_mesa IS NULL
  ORDER BY m.numero
");
$mesas_disponiveis = $result->fetch_all(MYSQLI_ASSOC);
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
  :root {
    --cor-principal: #e94e1b;
    --cor-sucesso: #198754;
    --cor-pendente: #f7b731;
    --cor-cancelada: #e94e1b;
    --cor-suave: #fff5f0;
    --cor-tabela-header: #fff3e6;
    --cor-tabela-zebra: #fff9f4;
    --cor-tabela-hover: #fff1e6;
    --cor-texto: #222;
  }
  body {
    background: var(--cor-suave);
  }
  .data-card {
    border-radius: 1.1rem;
    box-shadow: 0 2px 16px rgba(233,78,27,0.07);
    border: none;
    background: #fff;
    margin-bottom: 2rem;
    overflow: hidden;
    transition: box-shadow .18s;
  }
  .data-card:hover {
    box-shadow: 0 8px 32px rgba(233,78,27,0.13);
  }
  .card-header {
    border-radius: 1.1rem 1.1rem 0 0;
    background: #fff;
    color: var(--cor-principal) !important;
    border-bottom: 1px solid #f7b73133;
    padding: 1.1rem 1.5rem;
    font-size: 1.15rem;
    font-weight: 700;
    letter-spacing: .5px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .7rem;
  }
  .card-title {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: .5px;
  }
  .btn-outline-primary {
    border-radius: 2rem !important;
    font-weight: 600;
    letter-spacing: .2px;
    color: var(--cor-principal);
    border-color: var(--cor-principal);
    background: transparent;
    transition: background .15s, color .15s, border .15s;
  }
  .btn-outline-primary:hover, .btn-outline-primary:focus {
    background: var(--cor-principal);
    color: #fff;
    border-color: var(--cor-principal);
  }
  .btn-outline-secondary {
    border-radius: 2rem !important;
    font-weight: 600;
    letter-spacing: .2px;
    color: #6c757d;
    border-color: #adb5bd;
    background: transparent;
    transition: background .15s, color .15s, border .15s;
  }
  .btn-outline-secondary:hover, .btn-outline-secondary:focus {
    background: #adb5bd;
    color: #fff;
    border-color: #adb5bd;
  }
  .table thead th {
    background: var(--cor-tabela-header);
    color: var(--cor-principal);
    font-weight: 700;
    border-bottom: 2px solid #f7b73133;
    font-size: 1.05rem;
    letter-spacing: .3px;
  }
  .table-hover tbody tr:hover {
    background: var(--cor-tabela-hover);
    transition: background .2s;
  }
  .badge {
    border-radius: 1rem;
    font-size: 1rem;
    padding: .45em 1em;
    font-weight: 600;
    letter-spacing: .3px;
  }
  .modal-content {
    border-radius: 1.1rem;
    box-shadow: 0 2px 16px rgba(233,78,27,0.13);
  }
  .modal-header {
    background: #fff;
    color: var(--cor-principal);
    border-radius: 1.1rem 1.1rem 0 0;
    border-bottom: 1px solid #f7b73133;
  }
  .modal-title {
    font-weight: 700;
    letter-spacing: .5px;
  }
  .btn-close {
    filter: none;
  }
  .checkbox-list-mesas {
    display: flex;
    flex-wrap: wrap;
    gap: 0.7rem 1.5rem;
    max-height: 220px;
    overflow-y: auto;
    margin-bottom: 0.5rem;
  }
  .checkbox-list-mesas label {
    font-weight: 500;
    cursor: pointer;
    margin-bottom: 0;
    display: flex;
    align-items: center;
    gap: 0.4em;
  }
  @keyframes fadeInRow { to { opacity: 1; } }
  .table-responsive {
    overflow: visible !important;
  }
  .table td, .table th {
    overflow: visible !important;
  }
</style>

<div class="container mt-4">
  <!-- NOVO: Resumo rápido -->
  <div style="display:flex;gap:1.2rem;flex-wrap:wrap;margin-bottom:2.2rem;">
    <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px #e94e1b11;padding:1.1rem 2.2rem;min-width:180px;text-align:center;">
      <div style="font-size:1.05rem;font-weight:700;color:var(--cor-principal);">Total de Clientes <i class="bi bi-info-circle" title="Total de clientes cadastrados."></i></div>
      <div style="font-size:2.1rem;font-weight:800;"> <?= $total_clientes ?> </div>
    </div>
    <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px #e94e1b11;padding:1.1rem 2.2rem;min-width:180px;text-align:center;">
      <div style="font-size:1.05rem;font-weight:700;color:#198754;">Clientes Recentes <i class="bi bi-clock-history" title="Clientes com reservas nos últimos 30 dias."></i></div>
      <div style="font-size:2.1rem;font-weight:800;"> <?= $recentes_count ?> </div>
    </div>
  </div>
  <?php if (isset($_GET['removido']) && $_GET['removido'] == '1'): ?>
    <div class="alert alert-success alert-dismissible fade show" style="font-weight:600;font-size:1.05rem;box-shadow:0 2px 8px #19875422;">
      <i class="bi bi-check-circle-fill"></i> <b>Sucesso:</b> Cliente eliminado com sucesso!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <?php if (isset($_GET['erro']) && $_GET['erro'] == 'nao_pode_excluir'): ?>
    <div class="alert alert-warning alert-dismissible fade show" style="font-weight:600;font-size:1.05rem;box-shadow:0 2px 8px #f7b73122;">
      <i class="bi bi-exclamation-triangle-fill"></i> <b>Atenção:</b> Não é possível eliminar o cliente porque tem reservas futuras.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:1.2rem;">
      <h2 class="mb-4" style="margin-bottom:0!important;">Clientes</h2>
      <span class="badge bg-primary" style="font-size:1.1rem;padding:.7em 1.3em;font-weight:700;background:var(--cor-principal)!important;">Total: <?= $total_clientes ?></span>
    </div>
    <!-- Removido botão Novo Cliente -->
  </div>
  <div class="mb-3" style="text-align:right">
    <a href="imprimir_clientes.php" class="btn btn-outline-dark btn-sm" target="_blank">
      <i class="bi bi-printer me-1"></i> Imprimir
    </a>
    <a href="exportar_excel_clientes.php" class="btn btn-outline-dark btn-sm">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i> Exportar Excel
    </a>
    <a href="gerar_pdf_clientes.php" class="btn btn-warning btn-sm" style="color:#fff;background:#e94e1b;border:none;">
      <i class="bi bi-file-earmark-pdf me-1"></i> Gerar PDF
    </a>
  </div>
  <div class="pesquisa-barra-grande" style="display:flex;justify-content:center;margin:2.2rem 0 1.2rem 0;">
    <form method="get" style="width:100%;max-width:540px;display:flex;gap:.7rem;">
      <input type="text" name="pesquisa" class="form-control" placeholder="<?= $is_funcionario ? 'Pesquisar por nome...' : 'Pesquisar por nome, telefone, email ou NIF...' ?>" value="<?= htmlspecialchars($pesquisa ?? '') ?>">
      <button type="submit" class="btn btn-outline-primary" title="Pesquisar">
        <i class="bi bi-search"></i>
      </button>
      <?php if (!empty($pesquisa)): ?>
        <a href="clientes.php" class="btn btn-outline-secondary" title="Limpar pesquisa">
          <i class="bi bi-x-lg"></i>
        </a>
      <?php endif; ?>
    </form>
  </div>
  
  <!-- Informação para funcionários -->
  <?php if ($is_funcionario): ?>
    <div class="alert alert-info" style="font-weight:600;font-size:1.05rem;box-shadow:0 2px 8px #0dcaf022;margin-bottom:1.5rem;">
      <i class="bi bi-info-circle-fill"></i> <b>Modo Funcionário:</b> Você está visualizando apenas os nomes dos clientes e o número de reservas para proteger a privacidade dos dados pessoais.
    </div>
  <?php endif; ?>
  
  <div class="table-responsive">
    <table class="table table-striped table-bordered" style="min-width:700px;">
      <thead class="table-light" style="position:sticky;top:0;z-index:2;background:#fff3e6;">
        <tr>
          <th>Nome <i class="bi bi-info-circle" title="Nome do cliente."></i></th>
          <?php if (!$is_funcionario): ?>
          <th>Telefone</th>
          <th>Email</th>
          <th>NIF</th>
          <?php endif; ?>
          <th>Reservas <i class="bi bi-info-circle" title="Total de reservas feitas pelo cliente."></i></th>
          <?php if (!$is_funcionario): ?>
          <th>Ações</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clientes as $cliente): ?>
          <tr style="transition:background .18s, box-shadow .18s, transform .18s;opacity:0;animation:fadeInRow .7s forwards;<?php if ($cliente['total_reservas'] >= 10) echo 'background:#fffbe6;font-weight:600;'; ?>">
            <td>
              <?= htmlspecialchars($cliente['nome']) ?>
              <?php if (isset($cliente['data_criacao']) && $cliente['data_criacao'] >= $um_mes_atras): ?>
                <span class="badge bg-success ms-2" title="Cliente cadastrado nos últimos 30 dias."><i class="bi bi-person-plus"></i> Novo</span>
              <?php endif; ?>
            </td>
            <?php if (!$is_funcionario): ?>
            <td><?= htmlspecialchars($cliente['telefone']) ?></td>
            <td><?= htmlspecialchars($cliente['email']) ?></td>
            <td><?= htmlspecialchars($cliente['nif']) ?></td>
            <?php endif; ?>
            <td>
              <span class="badge bg-info text-dark" style="font-size:1rem;"> <?= $cliente['total_reservas'] ?> </span>
              <?php if (!$is_funcionario): ?>
              <a href="clientes.php?id_cliente=<?= $cliente['id_cliente'] ?>" class="btn btn-sm btn-outline-primary ms-2" title="Ver reservas do cliente"><i class="bi bi-calendar2-week"></i></a>
              <?php endif; ?>
            </td>
            <?php if (!$is_funcionario): ?>
            <td>
              <button class="btn btn-outline-danger btn-sm eliminar-cliente" data-id="<?= $cliente['id_cliente'] ?>" title="Eliminar cliente">
                <i class="bi bi-trash"></i> Eliminar
              </button>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
// Se foi passado um id_cliente, mostrar as reservas desse cliente
if (isset($_GET['id_cliente'])) {
    $id_cliente = intval($_GET['id_cliente']);
    $stmt = $conn->prepare("SELECT * FROM reservas WHERE id_cliente = ? ORDER BY data DESC, hora DESC");
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $reservas = $result->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="container mt-5">
      <h3>Reservas de <?php
        $stmtC = $conn->prepare("SELECT nome, email, telefone, nif FROM clientes WHERE id_cliente = ?");
        $stmtC->bind_param('i', $id_cliente);
        $stmtC->execute();
        $resultC = $stmtC->get_result();
        $c = $resultC->fetch_assoc();
        echo htmlspecialchars($c['nome']) . ' (' . htmlspecialchars($c['email']) . ' / ' . htmlspecialchars($c['telefone']) . ' / NIF: ' . htmlspecialchars($c['nif']) . ')';
        $stmtC->close();
      ?></h3>
      <div class="table-responsive">
        <table class="table table-bordered table-hover">
          <thead class="table-light">
            <tr>
              <th>Data</th>
              <th>Hora</th>
              <th>Nº Pessoas</th>
              <th>Evento</th>
              <th>Estado</th>
              <th>Observações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reservas as $res): ?>
              <tr>
                <td><?= htmlspecialchars($res['data']) ?></td>
                <td><?= htmlspecialchars($res['hora']) ?></td>
                <td><?= htmlspecialchars($res['n_pessoas']) ?></td>
                <td><?= htmlspecialchars($res['evento']) ?></td>
                <td><?= htmlspecialchars($res['estado']) ?></td>
                <td><?= nl2br(htmlspecialchars($res['observacoes'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <a href="clientes.php" class="btn btn-secondary mt-2">Voltar à lista de clientes</a>
    </div>
    <?php
}
?>

<script>
// Eliminar cliente via AJAX
function eliminarCliente(id, row) {
  if(confirm('⚠️ ATENÇÃO: Tem a certeza que deseja eliminar este cliente?\n\nEsta ação irá:\n• Remover TODAS as reservas do cliente\n• Eliminar o cliente permanentemente\n\nEsta ação não pode ser desfeita!')) {
    // Mostrar indicador de carregamento
    const button = row.querySelector('.eliminar-cliente');
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="bi bi-hourglass-split"></i> Eliminando...';
    button.disabled = true;
    
    fetch('clientes.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
      body: 'eliminar_cliente=' + encodeURIComponent(id)
    })
    .then(response => {
      if (!response.ok) {
        throw new Error('Erro na resposta do servidor');
      }
      return response.json();
    })
    .then(data => {
      if(data.success) {
        // Remover a linha da tabela com animação
        row.style.transition = 'opacity 0.5s, transform 0.5s';
        row.style.opacity = '0';
        row.style.transform = 'translateX(-100px)';
        
        setTimeout(() => {
          row.remove();
          // Mostrar mensagem de sucesso
          const alertDiv = document.createElement('div');
          alertDiv.className = 'alert alert-success alert-dismissible fade show';
          alertDiv.innerHTML = `
            <i class="bi bi-check-circle-fill"></i> Cliente eliminado com sucesso!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          `;
          document.querySelector('.container').insertBefore(alertDiv, document.querySelector('.container').firstChild);
          
          // Remover a mensagem após 3 segundos
          setTimeout(() => {
            if (alertDiv.parentNode) {
              alertDiv.remove();
            }
          }, 3000);
        }, 500);
      } else {
        throw new Error('Erro ao eliminar cliente');
      }
    })
    .catch(error => {
      console.error('Erro:', error);
      alert('❌ Erro ao eliminar cliente. Tente novamente.');
      // Restaurar o botão
      button.innerHTML = originalText;
      button.disabled = false;
    });
  }
}

// Adicionar event listeners quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.eliminar-cliente').forEach(function(button) {
    button.addEventListener('click', function(e) {
      e.preventDefault();
      const id = this.getAttribute('data-id');
      const row = this.closest('tr');
      eliminarCliente(id, row);
    });
  });
});

document.addEventListener('DOMContentLoaded', function() {
  const forms = document.querySelectorAll('form');
  forms.forEach(function(form) {
    form.addEventListener('submit', function(e) {
      let erro = false;
      const nifInput = form.querySelector("input[name='nif']");
      if (nifInput) {
        const nif = nifInput.value.trim();
        if (!/^\d{9}$/.test(nif)) {
          alert('O NIF deve ter 9 números.');
          erro = true;
        }
      }
      const telInput = form.querySelector("input[name='telefone']");
      if (telInput) {
        const tel = telInput.value.trim();
        if (!/^\d{9}$/.test(tel)) {
          alert('O telefone deve ter 9 números.');
          erro = true;
        }
      }
      if (erro) e.preventDefault();
    });
  });
});
</script>

<?php include 'includes/footer.php'; ?>