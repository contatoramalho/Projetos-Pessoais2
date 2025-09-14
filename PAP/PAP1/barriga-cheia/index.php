<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
// Permitir acesso do funcionário apenas a esta página
checkFuncionarioPermissao(['index.php']);
if (!isset($_SESSION['user_id'])) {
    header('Location: login_novo.php');
    exit();
}

// Definir se é admin
$is_admin = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Admin');
$is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');

$page_title = 'Dashboard';
include 'includes/header.php';

// Estatísticas (tabelas em minúsculas)
$result = $conn->query("SELECT COUNT(*) FROM reservas WHERE data = CURDATE()");
$reservas_hoje = $result->fetch_row()[0];
$result = $conn->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Pendente' AND data >= CURDATE()");
$reservas_pendentes = $result->fetch_row()[0];
// NOVO: Reservas Confirmadas e Canceladas
$result = $conn->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Confirmada' AND data >= CURDATE()");
$reservas_confirmadas = $result->fetch_row()[0];
$result = $conn->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Cancelada' AND data >= CURDATE()");
$reservas_canceladas = $result->fetch_row()[0];
$result = $conn->query("SELECT COUNT(*) FROM clientes");
$clientes_registrados = $result->fetch_row()[0];
// Últimas 5 reservas - Dados limitados para funcionários
if ($is_funcionario) {
    $query_reservas = "SELECT r.data, r.hora, r.n_pessoas, r.evento, r.estado, c.nome as nome_cliente FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente ORDER BY r.data DESC, r.hora DESC LIMIT 5";
} else {
    $query_reservas = "SELECT r.*, c.nome as nome_cliente FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente ORDER BY r.data DESC, r.hora DESC LIMIT 5";
}
$stmt_reservas = $conn->prepare($query_reservas);
$stmt_reservas->execute();
$result = $stmt_reservas->get_result();
$reservas = $result->fetch_all(MYSQLI_ASSOC);

// NOVO: Próximas 5 reservas - Dados limitados para funcionários
if ($is_funcionario) {
    $query_proximas = "SELECT r.data, r.hora, r.n_pessoas, r.evento, r.estado, c.nome as nome_cliente FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente WHERE r.data >= CURDATE() ORDER BY r.data ASC, r.hora ASC LIMIT 5";
} else {
    $query_proximas = "SELECT r.*, c.nome as nome_cliente FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente WHERE r.data >= CURDATE() ORDER BY r.data ASC, r.hora ASC LIMIT 5";
}
$stmt_proximas = $conn->prepare($query_proximas);
$stmt_proximas->execute();
$result_proximas = $stmt_proximas->get_result();
$proximas_reservas = $result_proximas->fetch_all(MYSQLI_ASSOC);
// NOVO: Top 3 clientes do mês - Dados limitados para funcionários
if ($is_funcionario) {
    $query_top_clientes = "SELECT c.nome, COUNT(*) as total FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente WHERE MONTH(r.data) = MONTH(CURDATE()) AND YEAR(r.data) = YEAR(CURDATE()) GROUP BY c.nome ORDER BY total DESC LIMIT 3";
} else {
    $query_top_clientes = "SELECT c.nome, COUNT(*) as total FROM reservas r JOIN clientes c ON r.id_cliente = c.id_cliente WHERE MONTH(r.data) = MONTH(CURDATE()) AND YEAR(r.data) = YEAR(CURDATE()) GROUP BY c.id_cliente, c.nome ORDER BY total DESC LIMIT 3";
}
$result_top = $conn->query($query_top_clientes);
$top_clientes = $result_top ? $result_top->fetch_all(MYSQLI_ASSOC) : [];

$query_mesas = "
  SELECT " . ($is_funcionario ? "c.nome" : "r.id_reserva, c.nome") . ", GROUP_CONCAT(m.numero ORDER BY m.numero SEPARATOR ' - ') as mesas, SUM(m.capacidade) as capacidade, COUNT(m.id_mesa) as total_mesas
  FROM reserva_mesa rm
  JOIN mesas m ON rm.id_mesa = m.id_mesa
  JOIN reservas r ON rm.id_reserva = r.id_reserva
  JOIN clientes c ON r.id_cliente = c.id_cliente
  WHERE rm.data = CURDATE()
    AND r.estado IN ('Pendente', 'Confirmada', 'em verificação')
  GROUP BY " . ($is_funcionario ? "c.nome" : "r.id_reserva, c.nome") . "
  ORDER BY MIN(m.numero)
";
$result_mesas = $conn->query($query_mesas);
$reservas_hoje_mesas = $result_mesas ? $result_mesas->fetch_all(MYSQLI_ASSOC) : [];
// NOVO: Ocupação das mesas hoje
$result = $conn->query("SELECT COUNT(*) FROM mesas");
$total_mesas = $result->fetch_row()[0];
$result = $conn->query("SELECT COUNT(DISTINCT id_mesa) FROM reserva_mesa WHERE data = CURDATE()");
$ocupadas_hoje = $result->fetch_row()[0];
$ocupacao_percent = $total_mesas > 0 ? round(($ocupadas_hoje / $total_mesas) * 100) : 0;
// NOVO: Reservas últimos 7 dias para gráfico
$reservas_7dias = [];
$result = $conn->query("SELECT data, COUNT(*) as total FROM reservas WHERE data >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND data <= CURDATE() GROUP BY data ORDER BY data");
while ($row = $result->fetch_assoc()) {
  $reservas_7dias[$row['data']] = $row['total'];
}
// Preencher dias sem reservas
for ($i = 6; $i >= 0; $i--) {
  $dia = date('Y-m-d', strtotime("-{$i} days"));
  if (!isset($reservas_7dias[$dia])) $reservas_7dias[$dia] = 0;
}
ksort($reservas_7dias);
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/fullcalendar.min.css">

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
  html, body {
    height: 100%;
    min-height: 100%;
  }
  body {
    background: var(--cor-suave) !important;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: var(--cor-texto);
    position: relative;
    min-height: 100vh;
    z-index: 1;
  }
  .dashboard-row {
    display: flex;
    gap: 2rem;
    margin-bottom: 2.5rem;
    flex-wrap: wrap;
    justify-content: center;
  }
  .dashboard-card {
    flex: 1 1 0;
    min-width: 240px;
    max-width: 340px;
    background: #fff;
    border-radius: 1.3rem;
    box-shadow: 0 4px 24px rgba(233,78,27,0.09);
    display: flex;
    flex-direction: row;
    align-items: center;
    padding: 1.6rem 2rem;
    transition: box-shadow .18s, transform .18s;
    margin-bottom: 0;
    gap: 1.2rem;
    border: 1px solid #f0f4fa;
  }
  .dashboard-card:hover {
    box-shadow: 0 12px 36px rgba(233,78,27,0.13);
    transform: translateY(-4px) scale(1.018);
  }
  .dashboard-icon-wrap {
    background: var(--cor-suave);
    border-radius: 50%;
    width: 56px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: .5rem;
    box-shadow: 0 2px 8px #e94e1b11;
  }
  .dashboard-icon {
    font-size: 2.2rem;
    opacity: 0.93;
  }
  .dashboard-card .dashboard-icon-wrap .dashboard-icon {
    color: var(--cor-principal);
  }
  .dashboard-card:nth-child(2) .dashboard-icon-wrap .dashboard-icon {
    color: var(--cor-sucesso);
  }
  .dashboard-card:nth-child(3) .dashboard-icon-wrap .dashboard-icon {
    color: var(--cor-pendente);
  }
  .dashboard-title {
    font-size: 1.03rem;
    font-weight: 600;
    margin-bottom: .2rem;
    letter-spacing: .1px;
    color: var(--cor-texto);
  }
  .dashboard-value {
    font-size: 2.1rem;
    font-weight: 800;
    margin-bottom: .1rem;
    letter-spacing: .5px;
    color: var(--cor-principal);
    line-height: 1;
  }
  .dashboard-card:nth-child(2) .dashboard-value {
    color: var(--cor-sucesso);
  }
  .dashboard-card:nth-child(3) .dashboard-value {
    color: var(--cor-pendente);
  }
  .dashboard-card small {
    color: #6c757d;
    font-size: .97rem;
    font-weight: 500;
  }
  .section-divider {
    height: 2px;
    background: #f7b73133;
    border: none;
    margin: 2.2rem 0 1.7rem 0;
    opacity: .7;
  }
  .dashboard-tables-row {
    display: flex;
    gap: 2rem;
    flex-wrap: wrap;
    align-items: stretch;
    justify-content: center;
  }
  .dashboard-table-card {
    flex: 1 1 0;
    min-width: 350px;
    background: #fff;
    border-radius: 1.3rem;
    box-shadow: 0 4px 24px rgba(233,78,27,0.07);
    margin-bottom: 0;
    display: flex;
    flex-direction: column;
    height: 100%;
    border: 1px solid #f0f4fa;
  }
  .dashboard-table-card .card-header {
    border-radius: 1.3rem 1.3rem 0 0;
    background: #fff;
    color: var(--cor-principal) !important;
    border-bottom: 1px solid #f7b73133;
    padding: 1.3rem 1.7rem 1.1rem 1.7rem;
    font-size: 1.18rem;
    font-weight: 800;
    letter-spacing: .5px;
    display: flex;
    align-items: center;
    gap: .7rem;
  }
  .dashboard-table-card .card-body {
    padding: 1.5rem 1.7rem 1.2rem 1.7rem;
    background: #fff;
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    border-radius: 1.3rem; /* Arredonda todos os cantos */
  }
  .table-responsive {
    margin-bottom: 0;
  }
  .table {
    margin-bottom: 0;
    border-radius: 1rem;
    overflow: hidden;
    background: #fff;
  }
  .table thead th {
    background: var(--cor-tabela-header);
    color: var(--cor-principal);
    font-weight: 800;
    border-bottom: 2px solid #f7b73133;
    font-size: 1.09rem;
    letter-spacing: .2px;
    text-transform: uppercase;
    padding-top: 1.1rem;
    padding-bottom: 1.1rem;
  }
  .table-striped > tbody > tr:nth-of-type(odd) {
    background-color: var(--cor-tabela-zebra);
  }
  .table-hover tbody tr:hover {
    background: var(--cor-tabela-hover);
    transition: background .2s;
  }
  .table td, .table th {
    vertical-align: middle;
    padding: 1.05rem .9rem;
    border-top: 1px solid #f7b73122;
  }
  .badge {
    border-radius: 1rem;
    font-size: 1rem;
    padding: .45em 1em;
    font-weight: 700;
    letter-spacing: .2px;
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
  .fw-semibold {
    font-weight: 600 !important;
  }
  .fw-bold {
    font-weight: 700 !important;
  }
  .table-empty-icon {
    font-size: 2.2rem;
    opacity: .4;
    margin-bottom: .5rem;
    color: var(--cor-principal);
  }
  /* Calendário mais esticado */
  #calendar {
    max-width: 1100px;
    margin: 0 auto 2rem auto;
    background: #fff;
    border-radius: 1.2rem;
    box-shadow: 0 4px 24px rgba(233,78,27,0.09);
    padding: 1.5rem 1.5rem 1.2rem 1.5rem;
  }
  /* Balões de reservas alaranjados */
  .fc-event, .fc-daygrid-event {
    background: var(--cor-principal, #e94e1b) !important;
    border: none !important;
    color: #fff !important;
    font-weight: 600;
    border-radius: 0.7rem !important;
    box-shadow: 0 2px 8px #e94e1b22;
    padding: 2px 8px !important;
  }
  .fc .fc-toolbar-title {
    color: var(--cor-principal, #e94e1b);
    font-weight: 800;
    letter-spacing: .5px;
  }
  @media (max-width: 991px) {
    .dashboard-row, .dashboard-tables-row {
      flex-direction: column;
      gap: 1.5rem;
    }
    .dashboard-card, .dashboard-table-card {
      max-width: 100%;
      min-width: 0;
    }
  }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;gap:1rem;flex-wrap:wrap;">
  <h2 style="margin:0;font-size:1.7rem;font-weight:800;color:var(--cor-principal);letter-spacing:.5px;">Dashboard</h2>
  <!-- Atalhos rápidos -->
  <div style="display:flex;gap:0.7rem;flex-wrap:wrap;">
    <a href="nova-reserva.php" class="btn btn-primary" style="background:var(--cor-principal);border:none;font-weight:600;">+ Nova Reserva</a>
    <?php if (!$is_funcionario): ?>
    <a href="clientes.php" class="btn btn-outline-secondary" style="font-weight:600;">Clientes</a>
    <a href="reservas.php" class="btn btn-outline-info" style="font-weight:600;">Reservas</a>
    <a href="relatorios.php" class="btn btn-outline-warning" style="font-weight:600;">Relatórios</a>
    <?php endif; ?>
  </div>
</div>
<!-- Alerta de reservas pendentes -->
<?php if ($reservas_pendentes > 5): ?>
  <div class="alert alert-warning" style="font-weight:600;font-size:1.08rem;box-shadow:0 2px 8px #f7b73122;">
    <i class="bi bi-exclamation-triangle-fill"></i> Atenção: Existem <b><?= $reservas_pendentes ?></b> reservas pendentes aguardando confirmação!
  </div>
<?php endif; ?>

<!-- Informação para funcionários -->
<?php if ($is_funcionario): ?>
  <div class="alert alert-info" style="font-weight:600;font-size:1.05rem;box-shadow:0 2px 8px #0dcaf022;">
    <i class="bi bi-info-circle-fill"></i> <b>Modo Funcionário:</b> Você está visualizando apenas os dados essenciais das reservas (nome, data, hora, pessoas, evento e estado) para proteger a privacidade dos clientes.
  </div>
<?php endif; ?>

<div class="dashboard-row">
  <div class="dashboard-card" title="Total de reservas feitas para hoje.">
    <div class="dashboard-icon-wrap"><i class="bi bi-calendar2-week dashboard-icon"></i></div>
    <div>
      <div class="dashboard-title">Reservas Hoje <i class="bi bi-info-circle" style="color:#aaa;cursor:help;" title="Total de reservas feitas para hoje."></i></div>
      <div class="dashboard-value"><?= $reservas_hoje ?></div>
      <small>Total de reservas para hoje</small>
    </div>
  </div>
  <div class="dashboard-card" title="Total de clientes únicos cadastrados.">
    <div class="dashboard-icon-wrap"><i class="bi bi-people-fill dashboard-icon"></i></div>
    <div>
      <div class="dashboard-title">Clientes Registrados <i class="bi bi-info-circle" style="color:#aaa;cursor:help;" title="Total de clientes únicos cadastrados."></i></div>
      <div class="dashboard-value"><?= $clientes_registrados ?></div>
      <small>Total de clientes únicos</small>
    </div>
  </div>
  <div class="dashboard-card" title="Reservas aguardando confirmação.">
    <div class="dashboard-icon-wrap"><i class="bi bi-hourglass-split dashboard-icon"></i></div>
    <div>
      <div class="dashboard-title">Reservas Pendentes <i class="bi bi-info-circle" style="color:#aaa;cursor:help;" title="Reservas aguardando confirmação."></i></div>
      <div class="dashboard-value"><?= $reservas_pendentes ?></div>
      <small>Reservas aguardando confirmação</small>
    </div>
  </div>
  <div class="dashboard-card" title="Reservas já confirmadas.">
    <div class="dashboard-icon-wrap"><i class="bi bi-check-circle-fill dashboard-icon" style="color:var(--cor-sucesso)"></i></div>
    <div>
      <div class="dashboard-title">Reservas Confirmadas <i class="bi bi-info-circle" style="color:#aaa;cursor:help;" title="Reservas já confirmadas."></i></div>
      <div class="dashboard-value" style="color:var(--cor-sucesso)"><?= $reservas_confirmadas ?></div>
      <small>Reservas já confirmadas</small>
    </div>
  </div>
  <div class="dashboard-card" title="Reservas canceladas.">
    <div class="dashboard-icon-wrap"><i class="bi bi-x-circle-fill dashboard-icon" style="color:var(--cor-cancelada)"></i></div>
    <div>
      <div class="dashboard-title">Reservas Canceladas <i class="bi bi-info-circle" style="color:#aaa;cursor:help;" title="Reservas canceladas."></i></div>
      <div class="dashboard-value" style="color:var(--cor-cancelada)"><?= $reservas_canceladas ?></div>
      <small>Reservas canceladas</small>
    </div>
  </div>
</div>

<hr class="section-divider">

<div class="dashboard-tables-row">
  <div class="dashboard-table-card">
    <div class="card-header">
      <i class="bi bi-clock-history"></i>Últimas Reservas
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Data</th>
              <th>Hora</th>
              <?php if (!$is_funcionario): ?>
              <th>Pessoas</th>
              <th>Evento</th>
              <?php endif; ?>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <?php
            foreach ($reservas as $reserva): ?>
              <tr>
                <td class="fw-bold"><?= htmlspecialchars($reserva['nome_cliente']) ?></td>
                <td><?= date('d/m/Y', strtotime($reserva['data'])) ?></td>
                <td><?= substr($reserva['hora'], 0, 5) ?></td>
                <?php if (!$is_funcionario): ?>
                <td><?= $reserva['n_pessoas'] ?> pessoas</td>
                <td><?= htmlspecialchars($reserva['evento']) ?></td>
                <?php endif; ?>
                <td>
                  <span class="badge bg-<?= 
                    $reserva['estado'] == 'Confirmada' ? 'success' : 
                    ($reserva['estado'] == 'Cancelada' ? 'danger' : 'warning') ?>">
                    <?= $reserva['estado'] ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($reservas) == 0): ?>
              <tr>
                <td colspan="<?= $is_funcionario ? '3' : '5' ?>" class="text-center text-muted py-4">
                  <i class="bi bi-emoji-frown table-empty-icon d-block"></i>
                  Nenhuma reserva encontrada
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  
  <div class="dashboard-table-card">
    <div class="card-header">
      <i class="bi bi-people-fill" style="color:var(--cor-principal)"></i>Mesas Ocupadas
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0">
          <thead>
            <tr>
              <th style="color:var(--cor-principal)">Mesa(s)</th>
              <th style="color:var(--cor-principal)">Capacidade</th>
              <?php if (!$is_funcionario): ?>
              <th style="color:var(--cor-principal)">Reserva</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php
            if (count($reservas_hoje_mesas) > 0):
              foreach ($reservas_hoje_mesas as $res): ?>
                <tr>
                  <td>
                    <span class="fw-bold" style="color:var(--cor-principal)">
                      <i class="bi bi-grid-1x2-fill me-1" style="color:var(--cor-principal)"></i>
                      <?= $res['mesas'] ?>
                      <?php if ($res['total_mesas'] > 1): ?>
                        <i class="bi bi-link-45deg ms-1" title="Mesas juntas" style="color:var(--cor-principal)"></i>
                      <?php endif; ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge bg-info"><?= $res['capacidade'] ?> pessoas</span>
                  </td>
                  <?php if (!$is_funcionario): ?>
                  <td>
                    <span class="fw-semibold"><?= htmlspecialchars($res['nome']) ?></span>
                  </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach;
            else: ?>
              <tr>
                <td colspan="<?= $is_funcionario ? '2' : '3' ?>" class="text-center text-muted py-4">
                  <i class="bi bi-emoji-smile table-empty-icon d-block"></i>
                  Nenhuma mesa ocupada hoje
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <!-- NOVO: Próximas Reservas -->
  <div class="dashboard-table-card">
    <div class="card-header">
      <i class="bi bi-calendar-event" style="color:var(--cor-principal)"></i>Próximas Reservas
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Data</th>
              <th>Hora</th>
              <?php if (!$is_funcionario): ?>
              <th>Pessoas</th>
              <th>Evento</th>
              <?php endif; ?>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($proximas_reservas as $prox): ?>
              <tr>
                <td class="fw-bold"><?= htmlspecialchars($prox['nome_cliente']) ?></td>
                <td><?= date('d/m/Y', strtotime($prox['data'])) ?></td>
                <td><?= substr($prox['hora'], 0, 5) ?></td>
                <?php if (!$is_funcionario): ?>
                <td><?= $prox['n_pessoas'] ?> pessoas</td>
                <td><?= htmlspecialchars($prox['evento']) ?></td>
                <?php endif; ?>
                <td>
                  <span class="badge bg-<?= 
                    $prox['estado'] == 'Confirmada' ? 'success' : 
                    ($prox['estado'] == 'Cancelada' ? 'danger' : 'warning') ?>">
                    <?= $prox['estado'] ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($proximas_reservas) == 0): ?>
              <tr>
                <td colspan="<?= $is_funcionario ? '3' : '5' ?>" class="text-center text-muted py-4">
                  <i class="bi bi-emoji-smile table-empty-icon d-block"></i>
                  Nenhuma próxima reserva
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="container mt-5">
  <div id="calendar"></div>
</div>

<!-- Modal para detalhes das reservas -->
<div class="modal fade" id="modalReservasDia" tabindex="-1" aria-labelledby="modalReservasDiaLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalReservasDiaLabel">Reservas do Dia</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body" id="modalReservasDiaBody">
        <!-- Conteúdo dinâmico -->
      </div>
    </div>
  </div>
</div>

<hr>
<div style="text-align:center;color:#bbb;font-size:.95rem;margin-top:1.5rem;">
  &copy; <?= date('Y') ?> Barriga Cheia. Todos os direitos reservados.
</div>

<?php include 'includes/footer.php'; ?>

<script src="assets/js/fullcalendar.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Buscar reservas do mês por AJAX
async function fetchReservasMes(start, end) {
  const resp = await fetch('api/calendar_reservas.php?start=' + start + '&end=' + end);
  return resp.json();
}

// Função para verificar se o horário é permitido (frontend)
function horarioPermitidoIndex(data, hora) {
    const d = new Date(data);
    const diaSemana = d.getDay(); // 0=domingo, 6=sábado
    if (diaSemana === 6) {
        return (hora >= '19:30' && hora <= '23:59');
    } else if (diaSemana === 0) {
        return (hora >= '12:00' && hora <= '17:00');
    }
    return false;
}

document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    locale: 'pt',
    height: 650,
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: ''
    },
    events: async function(fetchInfo, successCallback, failureCallback) {
      const data = await fetchReservasMes(fetchInfo.startStr, fetchInfo.endStr);
      // Para cada dia com reservas, criar um evento
      const eventos = data.map(dia => ({
        title: 'Ver detalhes das reservas',
        start: dia.data,
        allDay: true,
        extendedProps: { reservas: dia.reservas }
      }));
      successCallback(eventos);
    },
    eventClick: function(info) {
      const reservas = info.event.extendedProps.reservas;
      const isFuncionario = <?= $is_funcionario ? 'true' : 'false' ?>;
      let html = '';
      if (reservas && reservas.length) {
        html += '<ul class="list-group">';
        reservas.forEach(r => {
          if (isFuncionario) {
            html += `<li class="list-group-item">
              <b>${r.hora.substr(0,5)}</b> - ${r.cliente_nome} (${r.n_pessoas} pessoas, ${r.evento})
            </li>`;
          } else {
            html += `<li class="list-group-item">
              <b>${r.hora.substr(0,5)}</b> - ${r.cliente_nome} (${r.n_pessoas} pessoas, ${r.evento})
              <a href="editar-reserva.php?id=${r.id_reserva}" class="btn btn-sm btn-outline-primary float-end ms-2">Ver detalhes</a>
            </li>`;
          }
        });
        html += '</ul>';
      } else {
        html = '<div class="alert alert-info">Nenhuma reserva encontrada para este dia.</div>';
      }
      document.getElementById('modalReservasDiaBody').innerHTML = html;
      var modal = new bootstrap.Modal(document.getElementById('modalReservasDia'));
      modal.show();
    },
    eventContent: function(arg) {
      // Customiza o conteúdo do evento para mostrar botão laranja com texto 'Ver reservas'
      return { html: '<button class="btn btn-sm" style="background:#e94e1b;color:#fff;width:100%;font-weight:600;">Ver reservas</button>' };
    }
  });
  calendar.render();

  // Validação de horário permitido no formulário de reservas do index
  // Supondo que o formulário tenha campos com name='data' e name='hora'
  const form = document.querySelector('form');
  if (form) {
    form.addEventListener('submit', function(e) {
      const data = form.querySelector("input[name='data']").value;
      const hora = form.querySelector("input[name='hora']").value;
      if (data && hora) {
        const d = new Date(data);
        const diaSemana = d.getDay();
        let permitido = false;
        if (diaSemana === 6) {
          permitido = (hora >= '19:30' && hora <= '23:59');
        } else if (diaSemana === 0) {
          permitido = (hora >= '12:00' && hora <= '17:00');
        }
        if (!permitido) {
          alert('Só é possível reservar aos sábados das 19:30 às 00:00 e aos domingos das 12:00 às 17:00.');
          e.preventDefault();
          return false;
        }
      }
    });
  }

  // Validação simples de NIF no frontend
  // Supondo que o formulário tenha um campo com name='nif'
  const forms = document.querySelectorAll('form');
  forms.forEach(function(form) {
    form.addEventListener('submit', function(e) {
      let erro = false;
      // Remover validação do NIF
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

// Gráfico de reservas dos últimos 7 dias
const ctx = document.getElementById('graficoReservas7dias');
if (ctx) {
  const labels = <?= json_encode(array_map(function($d){return date('d/m', strtotime($d));}, array_keys($reservas_7dias))) ?>;
  const data = <?= json_encode(array_values($reservas_7dias)) ?>;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Reservas',
        data: data,
        backgroundColor: 'rgba(233,78,27,0.7)',
        borderRadius: 8,
        maxBarThickness: 38
      }]
    },
    options: {
      plugins: {legend: {display: false}},
      scales: {
        y: {beginAtZero: true, ticks: {stepSize: 1, precision:0}}
      }
    }
  });
}
</script>