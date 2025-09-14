<?php
// Importa configurações, autenticação e ligação à base de dados
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
// Permitir acesso apenas a administradores
checkFuncionarioPermissao(['index.php']);

// Definir se é funcionário
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');

$page_title = 'Reservas';
include 'includes/header.php';

// Filtro de reservas (por estado)
$filtro = $_GET['filtro'] ?? '';
$pesquisa = $_GET['pesquisa'] ?? '';
$data_filtro = $_GET['data'] ?? '';
// Por defeito, mostrar todas as reservas (sem filtro de estado)
// Só filtrar se o utilizador escolher explicitamente

// Função para obter reservas com filtro e pesquisa
function getReservasComPesquisa($filtro, $pesquisa, $data_filtro, $is_funcionario = false) {
    global $conn;
    
    // Dados limitados para funcionários
    if ($is_funcionario) {
        $sql = "SELECT r.id_reserva, r.data, r.hora, r.n_pessoas, r.evento, r.estado, c.nome as cliente_nome FROM reservas r LEFT JOIN clientes c ON r.id_cliente = c.id_cliente WHERE 1=1";
    } else {
        $sql = "SELECT r.*, c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email, r.nif as cliente_nif FROM reservas r LEFT JOIN clientes c ON r.id_cliente = c.id_cliente WHERE 1=1";
    }
    
    $params = [];
    $types = '';

    if ($filtro) {
        $sql .= " AND r.estado = ?";
        $params[] = $filtro;
        $types .= 's';
    }
    if ($pesquisa) {
        if ($is_funcionario) {
            // Funcionários só podem pesquisar por nome
            $sql .= " AND c.nome LIKE ?";
            $pesq = "%$pesquisa%";
            $params[] = $pesq;
            $types .= 's';
        } else {
            $sql .= " AND (c.nome LIKE ? OR c.telefone LIKE ? OR c.email LIKE ? OR r.nif LIKE ?)";
            $pesq = "%$pesquisa%";
            $params[] = $pesq;
            $params[] = $pesq;
            $params[] = $pesq;
            $params[] = $pesq;
            $types .= 'ssss';
        }
    }
    if ($data_filtro) {
        $sql .= " AND r.data = ?";
        $params[] = $data_filtro;
        $types .= 's';
    }
    $sql .= " ORDER BY r.data DESC, r.hora DESC";
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

$reservas = getReservasComPesquisa($filtro, $pesquisa, $data_filtro, $is_funcionario);

// Verificar se o limite de reservas para hoje foi atingido
$hoje = date('Y-m-d');
$stmtLimite = $conn->prepare("SELECT SUM(n_pessoas) FROM reservas WHERE data = ? AND estado IN ('Pendente','Confirmada','em verificação')");
$stmtLimite->bind_param('s', $hoje);
$stmtLimite->execute();
$stmtLimite->bind_result($total_pessoas_hoje);
$stmtLimite->fetch();
$stmtLimite->close();
if ($total_pessoas_hoje === null) $total_pessoas_hoje = 0;
$limite_atingido = ($total_pessoas_hoje >= 276);

// NOVO: Resumo rápido das reservas
// Reservas do dia
$stmt = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE data = ?");
$stmt->bind_param('s', $hoje);
$stmt->execute();
$stmt->bind_result($total_hoje);
$stmt->fetch();
$stmt->close();
// Pendentes hoje
$stmt = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE data = ? AND estado = 'Pendente'");
$stmt->bind_param('s', $hoje);
$stmt->execute();
$stmt->bind_result($pendentes_hoje);
$stmt->fetch();
$stmt->close();
// Confirmadas hoje
$stmt = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE data = ? AND estado = 'Confirmada'");
$stmt->bind_param('s', $hoje);
$stmt->execute();
$stmt->bind_result($confirmadas_hoje);
$stmt->fetch();
$stmt->close();
// Canceladas hoje
$stmt = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE data = ? AND estado = 'Cancelada'");
$stmt->bind_param('s', $hoje);
$stmt->execute();
$stmt->bind_result($canceladas_hoje);
$stmt->fetch();
$stmt->close();
// Pessoas reservadas hoje já existe: $total_pessoas_hoje
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
  :root {
    --cor-principal: #e94e1b;
    --cor-secundaria: #f7b731;
    --cor-suave: #fff5f0;
    --cor-tabela-header: #fff3e6;
    --cor-tabela-zebra: #fff9f4;
    --cor-tabela-hover: #fff1e6;
    --cor-texto: #222;
    --cor-sucesso: #198754;
    --cor-pendente: #f7b731;
    --cor-cancelada: #e94e1b;
  }
  body {
    background: var(--cor-suave);
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: var(--cor-texto);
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
    justify-content: space-between;
    align-items: center;
  }
  .card-title {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: .5px;
  }
  .pesquisa-barra-grande {
    display: flex;
    justify-content: center;
    margin: 2.2rem 0 1.2rem 0;
  }
  .pesquisa-barra-grande form {
    width: 100%;
    max-width: 540px;
    display: flex;
    gap: .7rem;
  }
  .pesquisa-barra-grande input[type="text"] {
    font-size: 1.25rem;
    padding: .8rem 1.2rem;
    border-radius: 2rem;
    border: 1.5px solid var(--cor-principal);
    flex: 1 1 0;
    box-shadow: 0 2px 8px #e94e1b11;
  }
  .pesquisa-barra-grande button,
  .pesquisa-barra-grande a.btn {
    font-size: 1.25rem;
    padding: .7rem 1.3rem;
    border-radius: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .btn-primary, .btn-outline-primary, .btn-outline-success, .btn-outline-danger, .btn-outline-dark {
    border-radius: 2rem !important;
    font-weight: 600;
    letter-spacing: .2px;
    transition: background .15s, color .15s, border .15s;
  }
  .btn-primary {
    background: var(--cor-principal);
    border-color: var(--cor-principal);
  }
  .btn-primary:hover, .btn-primary:focus {
    background: #c43d10;
    border-color: #c43d10;
  }
  .btn-outline-primary {
    color: var(--cor-principal);
    border-color: var(--cor-principal);
  }
  .btn-outline-primary:hover, .btn-outline-primary:focus {
    background: var(--cor-principal);
    color: #fff;
    border-color: var(--cor-principal);
  }
  .btn-outline-success {
    color: var(--cor-sucesso);
    border-color: var(--cor-sucesso);
  }
  .btn-outline-success:hover, .btn-outline-success:focus {
    background: var(--cor-sucesso);
    color: #fff;
    border-color: var(--cor-sucesso);
  }
  .btn-outline-danger {
    color: var(--cor-cancelada);
    border-color: var(--cor-cancelada);
  }
  .btn-outline-danger:hover, .btn-outline-danger:focus {
    background: var(--cor-cancelada);
    color: #fff;
    border-color: var(--cor-cancelada);
  }
  .btn-outline-dark {
    color: #222;
    border-color: #bbb;
  }
  .btn-outline-dark:hover, .btn-outline-dark:focus {
    background: #222;
    color: #fff;
    border-color: #222;
  }
  .btn-group .btn {
    margin-right: 0.2rem;
  }
  .table thead th {
    background: var(--cor-tabela-header);
    color: var(--cor-principal);
    font-weight: 700;
    border-bottom: 2px solid #f7b73133;
    font-size: 1.05rem;
    letter-spacing: .3px;
    text-transform: uppercase;
    padding-top: .8rem;
    padding-bottom: .8rem;
  }
  .table-striped > tbody > tr:nth-of-type(odd) {
    background-color: var(--cor-tabela-zebra);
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
    box-shadow: 0 2px 8px #e94e1b08;
  }
  .badge.bg-success {
    background: var(--cor-sucesso) !important;
    color: #fff !important;
  }
  .badge.bg-secondary {
    background: #adb5bd !important;
    color: #fff !important;
  }
  .badge.bg-info {
    background: var(--cor-tabela-header) !important;
    color: var(--cor-principal) !important;
    border: 1px solid #f7b73155;
  }
  .badge.bg-warning {
    background: var(--cor-pendente) !important;
    color: #fff !important;
  }
  .badge.bg-danger {
    background: var(--cor-cancelada) !important;
    color: #fff !important;
  }
  .table-responsive {
    overflow: visible !important;
  }
  .table td, .table th {
    overflow: visible !important;
  }
  .table thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: var(--cor-tabela-header);
  }
  .table tbody tr {
    transition: background .18s, box-shadow .18s, transform .18s;
    opacity: 0;
    animation: fadeInRow .7s forwards;
  }
  @keyframes fadeInRow {
    to { opacity: 1; }
  }
  .table tbody tr.reserva-hoje {
    background: #fffbe6 !important;
    box-shadow: 0 2px 12px #f7b73122;
    font-weight: 600;
  }
  .table tbody tr:hover {
    background: #ffe7d1 !important;
    transform: scale(1.01);
    box-shadow: 0 4px 18px #e94e1b11;
  }
  .dropdown-action {
    min-width: 140px;
  }
</style>

<div style="display:flex;justify-content:flex-start;align-items:center;gap:1.2rem;margin-bottom:1.5rem;">
  <h2 class="mb-4" style="margin-bottom:0!important;">Reservas</h2>
  <span class="badge bg-primary" style="font-size:1.1rem;padding:.7em 1.3em;font-weight:700;background:#e94e1b!important;">Total: <?= count($reservas) ?></span>
</div>

<!-- NOVO: Resumo rápido das reservas -->
<div style="display:flex;gap:1.2rem;flex-wrap:wrap;margin-bottom:2.2rem;">
  <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px #e94e1b11;padding:1.1rem 2.2rem;min-width:180px;text-align:center;">
    <div style="font-size:1.05rem;font-weight:700;color:var(--cor-principal);">Reservas Hoje <i class="bi bi-info-circle" title="Total de reservas para hoje."></i></div>
    <div style="font-size:2.1rem;font-weight:800;"><?= $total_hoje ?></div>
  </div>
  <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px #e94e1b11;padding:1.1rem 2.2rem;min-width:180px;text-align:center;">
    <div style="font-size:1.05rem;font-weight:700;color:var(--cor-pendente);">Pendentes <i class="bi bi-info-circle" title="Reservas pendentes para hoje."></i></div>
    <div style="font-size:2.1rem;font-weight:800;"><?= $pendentes_hoje ?></div>
  </div>
  <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px #e94e1b11;padding:1.1rem 2.2rem;min-width:180px;text-align:center;">
    <div style="font-size:1.05rem;font-weight:700;color:var(--cor-sucesso);">Confirmadas <i class="bi bi-info-circle" title="Reservas confirmadas para hoje."></i></div>
    <div style="font-size:2.1rem;font-weight:800;"><?= $confirmadas_hoje ?></div>
  </div>
  <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px #e94e1b11;padding:1.1rem 2.2rem;min-width:180px;text-align:center;">
    <div style="font-size:1.05rem;font-weight:700;color:var(--cor-cancelada);">Canceladas <i class="bi bi-info-circle" title="Reservas canceladas para hoje."></i></div>
    <div style="font-size:2.1rem;font-weight:800;"><?= $canceladas_hoje ?></div>
  </div>
  <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px #e94e1b11;padding:1.1rem 2.2rem;min-width:180px;text-align:center;">
    <div style="font-size:1.05rem;font-weight:700;color:var(--cor-principal);">Pessoas Reservadas Hoje <i class="bi bi-info-circle" title="Total de pessoas reservadas para hoje."></i></div>
    <div style="font-size:2.1rem;font-weight:800;"><?= $total_pessoas_hoje ?></div>
  </div>
</div>
<!-- Barra de progresso de lotação do dia -->
<div style="max-width:600px;margin-bottom:2rem;">
  <div style="font-weight:600;margin-bottom:.3rem;">Lotação do dia (276 pessoas)</div>
  <div class="progress" style="height:1.5rem;background:#f7b73133;">
    <div class="progress-bar" role="progressbar" style="width: <?= min(100, round(($total_pessoas_hoje/276)*100)) ?>%;background:var(--cor-principal);font-weight:700;" aria-valuenow="<?= $total_pessoas_hoje ?>" aria-valuemin="0" aria-valuemax="276">
      <?= $total_pessoas_hoje ?> / 276 pessoas (<?= min(100, round(($total_pessoas_hoje/276)*100)) ?>%)
    </div>
  </div>
</div>

<!-- Filtros visuais avançados -->
<div style="display:flex;gap:1rem;align-items:center;margin-bottom:1.2rem;flex-wrap:wrap;">
  <form method="get" style="display:flex;gap:.7rem;align-items:center;flex-wrap:wrap;">
    <div class="btn-group" role="group" aria-label="Filtro de estado">
      <?php foreach ($estados as $val => $label): ?>
        <button type="submit" name="filtro" value="<?= $val ?>" class="btn btn-<?= $estado_cores[$val] ?><?= ($filtro === $val) ? ' active' : '' ?>" title="Filtrar por <?= strtolower($label) ?>">
          <?= $label ?>
        </button>
      <?php endforeach; ?>
    </div>
    <input type="date" name="data" class="form-control" value="<?= htmlspecialchars($data_filtro) ?>" style="max-width:160px;">
    <input type="text" name="pesquisa" class="form-control" placeholder="<?= $is_funcionario ? 'Pesquisar por nome...' : 'Pesquisar por nome, telefone, email ou NIF...' ?>" value="<?= htmlspecialchars($pesquisa) ?>" style="max-width:220px;">
    <button type="submit" class="btn btn-outline-primary" title="Pesquisar"><i class="bi bi-search"></i></button>
    <?php if ($filtro || $pesquisa || !empty($data_filtro)): ?>
      <a href="reservas.php" class="btn btn-outline-secondary" title="Limpar filtros"><i class="bi bi-x-lg"></i></a>
    <?php endif; ?>
  </form>
</div>

<!-- Informação para funcionários -->
<?php if ($is_funcionario): ?>
  <div class="alert alert-info" style="font-weight:600;font-size:1.05rem;box-shadow:0 2px 8px #0dcaf022;margin-bottom:1.5rem;">
    <i class="bi bi-info-circle-fill"></i> <b>Modo Funcionário:</b> Você está visualizando apenas os dados essenciais das reservas (nome, data, hora, pessoas, evento e estado) para proteger a privacidade dos clientes.
  </div>
<?php endif; ?>
<div class="mb-3" style="text-align:right">
  <a href="imprimir_reservas.php" class="btn btn-outline-dark btn-sm" target="_blank">
    <i class="bi bi-printer me-1"></i> Imprimir
  </a>
  <a href="exportar_excel_reservas.php" class="btn btn-outline-dark btn-sm">
    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Exportar Excel
  </a>
  <a href="gerar_pdf_fpdf.php" class="btn btn-warning btn-sm" style="color:#fff;background:#e94e1b;border:none;">
    <i class="bi bi-file-earmark-pdf me-1"></i> Gerar PDF 
  </a>
</div>

<div class="data-card">
  <div class="card-header">
    <span><i class="bi bi-calendar2-week me-2"></i>Gestão de Reservas</span>
    <div class="d-flex align-items-center">
      <a href="nova-reserva.php" class="btn btn-primary btn-sm me-2" id="btnNovaReserva" <?= $limite_atingido ? 'disabled style="pointer-events:none;opacity:.6;"' : '' ?>>
        <i class="bi bi-plus-lg me-1"></i> Nova Reserva
      </a>
    </div>
  </div>
  <?php if ($limite_atingido): ?>
    <div class="alert alert-warning text-center fw-bold mb-0" style="font-size:1.1rem;">Limite máximo de pessoas para hoje atingido (276). Não é possível criar novas reservas para hoje. Se alguma reserva for cancelada, novas vagas ficarão disponíveis.</div>
  <?php endif; ?>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <?php if (!$is_funcionario): ?><th>ID</th><?php endif; ?>
            <th>Nome</th>
            <?php if (!$is_funcionario): ?>
            <th>Telefone</th>
            <th>Email</th>
            <th>NIF</th>
            <?php endif; ?>
            <th>Data</th>
            <th>Hora</th>
            <th>Pessoas</th>
            <th>Evento <i class="bi bi-info-circle" title="Tipo de evento da reserva."></i></th>
            <th>Estado</th>
            <th>Ações</th>
            <?php if (!$is_funcionario): ?><th>Remover</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reservas as $reserva): ?>
            <?php $isHoje = ($reserva['data'] === $hoje); ?>
            <tr id="reserva-<?= $reserva['id_reserva'] ?>" class="<?= $isHoje ? 'reserva-hoje' : '' ?>">
              <?php if (!$is_funcionario): ?><td><?= $reserva['id_reserva'] ?></td><?php endif; ?>
              <td><?= htmlspecialchars($reserva['cliente_nome'] ?? '') ?></td>
              <?php if (!$is_funcionario): ?>
              <td><?= htmlspecialchars($reserva['cliente_telefone'] ?? '') ?></td>
              <td><?= htmlspecialchars($reserva['cliente_email'] ?? '') ?></td>
              <td><?= htmlspecialchars($reserva['cliente_nif'] ?? '') ?></td>
              <?php endif; ?>
              <td><?= date('d/m/Y', strtotime($reserva['data'])) ?></td>
              <td><?= substr($reserva['hora'], 0, 5) ?></td>
              <td><?= $reserva['n_pessoas'] ?></td>
              <td>
                <span class="badge bg-<?= 
                  $reserva['evento'] == 'casamentos' ? 'secondary' :
                  ($reserva['evento'] == 'aniversarios' ? 'warning' :
                  ($reserva['evento'] == 'empresa' ? 'info' :
                  ($reserva['evento'] == 'batizados' ? 'success' : 'primary'))) ?>">
                  <?= ucfirst($reserva['evento']) ?>
                </span>
              </td>
              <td>
                <span id="estado-<?= $reserva['id_reserva'] ?>" class="badge bg-<?= 
                  $reserva['estado'] == 'Confirmada' ? 'success' : 
                  ($reserva['estado'] == 'Cancelada' ? 'danger' : 'warning') ?>">
                  <?php if ($reserva['estado'] == 'Confirmada'): ?>
                    <i class="bi bi-check-circle-fill" title="Confirmada"></i>
                  <?php elseif ($reserva['estado'] == 'Cancelada'): ?>
                    <i class="bi bi-x-circle-fill" title="Cancelada"></i>
                  <?php else: ?>
                    <i class="bi bi-hourglass-split" title="Pendente"></i>
                  <?php endif; ?>
                  <?= $reserva['estado'] ?>
                </span>
              </td>
              <td>
                <div class="btn-group btn-group-sm" role="group">
                  <?php if (!$is_funcionario): ?>
                    <a href="editar-reserva.php?id=<?= $reserva['id_reserva'] ?>" class="btn btn-outline-primary" title="Editar reserva">
                      <i class="bi bi-pencil-square"></i> Editar
                    </a>
                  <?php endif; ?>
                  <?php if ($reserva['estado'] == 'Pendente'): ?>
                    <button class="btn btn-outline-success" onclick="confirmarReserva(<?= $reserva['id_reserva'] ?>);return false;" title="Confirmar reserva">
                      <i class="bi bi-check-lg"></i> Confirmar
                    </button>
                  <?php endif; ?>
                  <button class="btn btn-outline-danger" onclick="cancelarReserva(<?= $reserva['id_reserva'] ?>);return false;" title="Cancelar reserva">
                    <i class="bi bi-x-lg"></i> Cancelar
                  </button>
                </div>
              </td>
              <?php if (!$is_funcionario): ?>
              <td>
                <?php
                  $is_admin = isset($_SESSION['user']) && $_SESSION['user']['tipo'] === 'admin';
                  $dataReserva = $reserva['data'];
                  $hoje = date('Y-m-d');
                  if ($is_admin || $dataReserva >= $hoje) {
                ?>
                  <button class="btn btn-outline-danger btn-sm" onclick="removerReserva(<?= $reserva['id_reserva'] ?>, '<?= $dataReserva ?>');return false;" title="Remover reserva">
                    <i class="bi bi-trash"></i> Remover
                  </button>
                <?php } ?>
              </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <?php if (count($reservas) == 0): ?>
            <tr>
              <td colspan="<?= $is_funcionario ? '6' : '11' ?>" class="text-center text-muted py-4">
                <i class="bi bi-emoji-frown fs-3 mb-2 d-block"></i>
                Nenhuma reserva encontrada
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
// Função para cancelar uma reserva
function cancelarReserva(id) {
  if(confirm('⚠️ Tem a certeza que deseja cancelar esta reserva?\n\nEsta ação irá marcar a reserva como cancelada.')) {
    // Encontrar o botão e mostrar indicador de carregamento
    const button = document.querySelector(`button[onclick*="cancelarReserva(${id}"]`);
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="bi bi-hourglass-split"></i> Cancelando...';
    button.disabled = true;
    
    fetch('cancelar-reserva.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'id=' + encodeURIComponent(id)
    })
    .then(response => {
      if (!response.ok) {
        throw new Error('Erro na resposta do servidor');
      }
      return response.json();
    })
    .then(resp => {
      if(resp.status === 'OK') {
        const badge = document.getElementById('estado-' + id);
        badge.className = 'badge bg-danger';
        badge.innerHTML = '<i class="bi bi-x-circle-fill" title="Cancelada"></i> Cancelada';
        
        // Mostrar mensagem de sucesso
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-warning alert-dismissible fade show';
        alertDiv.innerHTML = `
          <i class="bi bi-check-circle-fill"></i> Reserva cancelada com sucesso!
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.querySelector('.data-card').insertBefore(alertDiv, document.querySelector('.data-card').firstChild);
        
        // Remover a mensagem após 3 segundos
        setTimeout(() => {
          if (alertDiv.parentNode) {
            alertDiv.remove();
          }
        }, 3000);
      } else {
        throw new Error(resp.msg || 'Erro ao cancelar reserva');
      }
    })
    .catch(error => {
      console.error('Erro:', error);
      alert('❌ Erro ao cancelar reserva. Tente novamente.');
    })
    .finally(() => {
      // Restaurar o botão
      button.innerHTML = originalText;
      button.disabled = false;
    });
  }
}

// Função para confirmar uma reserva
function confirmarReserva(id) {
  // Encontrar o botão e mostrar indicador de carregamento
  const button = document.querySelector(`button[onclick*="confirmarReserva(${id}"]`);
  const originalText = button.innerHTML;
  button.innerHTML = '<i class="bi bi-hourglass-split"></i> Confirmando...';
  button.disabled = true;
  
  fetch('confirmar-reserva.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'id=' + encodeURIComponent(id)
  })
  .then(response => {
    if (!response.ok) {
      throw new Error('Erro na resposta do servidor');
    }
    return response.json();
  })
  .then(resp => {
    if(resp.status === 'OK') {
      const badge = document.getElementById('estado-' + id);
      badge.className = 'badge bg-success';
      badge.innerHTML = '<i class="bi bi-check-circle-fill" title="Confirmada"></i> Confirmada';
      
      // Mostrar mensagem de sucesso
      const alertDiv = document.createElement('div');
      alertDiv.className = 'alert alert-success alert-dismissible fade show';
      alertDiv.innerHTML = `
        <i class="bi bi-check-circle-fill"></i> Reserva confirmada com sucesso!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      `;
      document.querySelector('.data-card').insertBefore(alertDiv, document.querySelector('.data-card').firstChild);
      
      // Remover a mensagem após 3 segundos
      setTimeout(() => {
        if (alertDiv.parentNode) {
          alertDiv.remove();
        }
      }, 3000);
    } else {
      throw new Error(resp.msg || 'Erro ao confirmar reserva');
    }
  })
  .catch(error => {
    console.error('Erro:', error);
    alert('❌ Erro ao confirmar reserva. Tente novamente.');
  })
  .finally(() => {
    // Restaurar o botão
    button.innerHTML = originalText;
    button.disabled = false;
  });
}

// Função para remover uma reserva (restrição admin)
function removerReserva(id, dataReserva) {
  const hoje = new Date().toISOString().slice(0,10);
  if (dataReserva < hoje && !<?= json_encode($is_admin) ?>) {
    alert('Apenas administradores podem eliminar reservas antigas.');
    return;
  }
  
  if(confirm('⚠️ ATENÇÃO: Tem a certeza que deseja remover esta reserva?\n\nEsta ação irá:\n• Remover a reserva permanentemente\n• Remover todas as associações com mesas\n• Esta ação não pode ser desfeita!')) {
    // Encontrar o botão e mostrar indicador de carregamento
    const button = document.querySelector(`button[onclick*="removerReserva(${id}"]`);
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="bi bi-hourglass-split"></i> Removendo...';
    button.disabled = true;
    
    fetch('remover-reserva.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'id=' + encodeURIComponent(id)
    })
    .then(response => {
      if (!response.ok) {
        throw new Error('Erro na resposta do servidor');
      }
      return response.json();
    })
    .then(resp => {
      if(resp.status === 'OK') {
        const row = document.getElementById('reserva-' + id);
        if(row) {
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
              <i class="bi bi-check-circle-fill"></i> Reserva removida com sucesso!
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('.data-card').insertBefore(alertDiv, document.querySelector('.data-card').firstChild);
            
            // Remover a mensagem após 3 segundos
            setTimeout(() => {
              if (alertDiv.parentNode) {
                alertDiv.remove();
              }
            }, 3000);
          }, 500);
        }
      } else {
        throw new Error(resp.msg || 'Erro ao remover reserva');
      }
    })
    .catch(error => {
      console.error('Erro:', error);
      alert('❌ Erro ao remover reserva. Tente novamente.');
      // Restaurar o botão
      button.innerHTML = originalText;
      button.disabled = false;
    });
  }
}
// Garantir que dropdown não fecha antes da ação
// (Bootstrap 5: dropdown fecha automaticamente, mas como usamos links, não há submit de form)
document.querySelectorAll('.dropdown-menu a.dropdown-item').forEach(function(link){
  link.addEventListener('click', function(e){
    if(this.getAttribute('href')==='#') e.preventDefault();
  });
});
</script>

<script>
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