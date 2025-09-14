<?php
// Importa configurações, autenticação e ligação à base de dados
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
checkFuncionarioPermissao(['index.php']);

// Garante que o utilizador está autenticado
checkAuth();

$page_title = 'Relatórios';
include 'includes/header.php';

// Estatísticas para relatórios: reservas por mês (últimos 6 meses)
$result = $conn->query("
  SELECT DATE_FORMAT(data, '%Y-%m') as mes, COUNT(*) as total, 
         SUM(CASE WHEN estado = 'Confirmada' THEN 1 ELSE 0 END) as confirmadas,
         SUM(CASE WHEN estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas
  FROM reservas
  WHERE data >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY DATE_FORMAT(data, '%Y-%m')
  ORDER BY mes
");
$reservas_mes = $result->fetch_all(MYSQLI_ASSOC);

// Estatísticas de faturamento: soma de pessoas * valor por evento só para reservas confirmadas
$result = $conn->query("
  SELECT DATE_FORMAT(data, '%Y-%m') as mes, 
         SUM(
           CASE 
             WHEN evento = 'casual' THEN n_pessoas * 40
             WHEN evento = 'aniversarios' THEN n_pessoas * 50
             WHEN evento = 'casamentos' THEN n_pessoas * 350
             WHEN evento = 'batizados' THEN n_pessoas * 300
             WHEN evento = 'empresa' THEN n_pessoas * 60
             ELSE n_pessoas * 40
           END
         ) as estimativa
  FROM reservas
  WHERE data >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    AND estado = 'Confirmada'
  GROUP BY DATE_FORMAT(data, '%Y-%m')
  ORDER BY mes
");
$faturamento_mes = $result->fetch_all(MYSQLI_ASSOC);

// Filtros por período
$data_ini = $_GET['data_ini'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

// Resumo rápido
// Total de reservas
$res = $conn->query("SELECT COUNT(*) FROM reservas WHERE data BETWEEN '$data_ini' AND '$data_fim'");
$total_reservas = $res->fetch_row()[0];
// Total de clientes únicos
$res = $conn->query("SELECT COUNT(DISTINCT id_cliente) FROM reservas WHERE data BETWEEN '$data_ini' AND '$data_fim'");
$total_clientes = $res->fetch_row()[0];
// Total de mesas utilizadas
$res = $conn->query("SELECT COUNT(DISTINCT id_mesa) FROM reserva_mesa WHERE data BETWEEN '$data_ini' AND '$data_fim'");
$total_mesas = $res->fetch_row()[0];
// Confirmadas
$res = $conn->query("SELECT COUNT(*) FROM reservas WHERE estado='Confirmada' AND data BETWEEN '$data_ini' AND '$data_fim'");
$total_confirmadas = $res->fetch_row()[0];
// Canceladas
$res = $conn->query("SELECT COUNT(*) FROM reservas WHERE estado='Cancelada' AND data BETWEEN '$data_ini' AND '$data_fim'");
$total_canceladas = $res->fetch_row()[0];

// NOVO: Estatísticas para gráficos
// Estados das reservas no período
$res = $conn->query("SELECT estado, COUNT(*) as total FROM reservas WHERE data BETWEEN '$data_ini' AND '$data_fim' GROUP BY estado");
$estados = [];
while ($row = $res->fetch_assoc()) $estados[$row['estado']] = $row['total'];
// Tipos de evento
$res = $conn->query("SELECT evento, COUNT(*) as total FROM reservas WHERE data BETWEEN '$data_ini' AND '$data_fim' GROUP BY evento");
$eventos = [];
while ($row = $res->fetch_assoc()) $eventos[$row['evento'] ?: 'Outro'] = $row['total'];
// Faturamento total
$faturamento_total = 0;
foreach ($faturamento_mes as $f) $faturamento_total += $f['estimativa'];
// Faturamento médio
$ticket_medio = $total_reservas > 0 ? round($faturamento_total / $total_reservas, 2) : 0;

// Garantir que os gráficos de pizza nunca fiquem vazios
if (empty($estados)) $estados = ['Sem dados' => 1];
if (empty($eventos)) $eventos = ['Sem dados' => 1];
// Garantir que os gráficos de barras/linhas nunca fiquem vazios
if (empty($faturamento_mes)) $faturamento_mes = [['mes' => 'Sem dados', 'estimativa' => 0]];
if (empty($reservas_mes)) $reservas_mes = [['mes' => 'Sem dados', 'total' => 0, 'confirmadas' => 0, 'canceladas' => 0]];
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
  .relatorio-cards {
    display: flex;
    gap: 1.2rem;
    flex-wrap: wrap;
    margin-bottom: 2.2rem;
    justify-content: center;
  }
  .relatorio-card {
    background: #fff;
    border-radius: 1.1rem;
    box-shadow: 0 2px 16px #e94e1b11;
    padding: 1.1rem 2.2rem;
    min-width: 180px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
  }
  .relatorio-card .icon {
    font-size: 2.2rem;
    margin-bottom: .3rem;
    opacity: 0.85;
  }
  .relatorio-card .info {
    font-size: 1.05rem;
    font-weight: 700;
    margin-bottom: .2rem;
    display: flex;
    align-items: center;
    gap: .3em;
  }
  .relatorio-card .valor {
    font-size: 2.1rem;
    font-weight: 800;
    color: var(--cor-principal);
    line-height: 1;
  }
  .relatorio-card.confirmadas .valor { color: var(--cor-sucesso); }
  .relatorio-card.canceladas .valor { color: var(--cor-cancelada); }
  .relatorio-card.mesas .valor { color: var(--cor-secundaria); }
  .relatorio-card.faturamento .valor { color: var(--cor-sucesso); }
  .relatorio-card .tooltip-i {
    color: #aaa;
    cursor: help;
    font-size: 1.1em;
  }
  .relatorio-estatisticas {
    display: flex;
    gap: 2.2rem;
    flex-wrap: wrap;
    margin-bottom: 2.2rem;
    justify-content: center;
  }
  .relatorio-estatistica {
    background: #fff;
    border-radius: 1.1rem;
    box-shadow: 0 2px 16px #e94e1b11;
    padding: 1.1rem 2.2rem;
    min-width: 220px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
  }
  .relatorio-graficos {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    gap: 2.5rem;
    justify-content: center;
    margin-bottom: 2.5rem;
    margin-top: 2.5rem;
  }
  .relatorio-grafico-card {
    background: #fff;
    border-radius: 1.1rem;
    box-shadow: 0 2px 16px #e94e1b11;
    padding: 1.5rem 2.2rem;
    min-width: 340px;
    max-width: 520px;
    display: flex;
    flex-direction: column;
    align-items: center;
  }
  .relatorio-grafico-card .grafico-titulo {
    font-weight: 700;
    font-size: 1.1rem;
    margin-bottom: .7rem;
    color: var(--cor-principal);
    display: flex;
    align-items: center;
    gap: .5em;
  }
  @media (max-width: 900px) {
    .relatorio-graficos { grid-template-columns: 1fr; }
  }
</style>

<h2 class="mb-4">Relatórios</h2>
<div class="mb-3" style="text-align:right">
  <a href="imprimir_relatorios.php" class="btn btn-outline-dark btn-sm" target="_blank">
    <i class="bi bi-printer me-1"></i> Imprimir
  </a>
  <a href="exportar_excel_relatorios.php" class="btn btn-outline-dark btn-sm">
    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Exportar Excel
  </a>
  <a href="gerar_pdf_relatorios.php" class="btn btn-warning btn-sm" style="color:#fff;background:#e94e1b;border:none;">
    <i class="bi bi-file-earmark-pdf me-1"></i> Gerar PDF
  </a>
</div>

<!-- Filtros por período e cards de resumo -->
<div class="container mb-4 mt-2">
  <form method="get" style="display:flex;gap:1.2rem;align-items:center;flex-wrap:wrap;justify-content:center;margin-bottom:1.5rem;">
    <label>De: <input type="date" name="data_ini" class="form-control" value="<?= htmlspecialchars($data_ini) ?>"></label>
    <label>Até: <input type="date" name="data_fim" class="form-control" value="<?= htmlspecialchars($data_fim) ?>"></label>
    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button>
    <?php if (!empty($_GET['data_ini']) || !empty($_GET['data_fim'])): ?>
      <a href="relatorios.php" class="btn btn-outline-secondary" title="Limpar filtros"><i class="bi bi-x-lg"></i></a>
    <?php endif; ?>
  </form>
  <div class="relatorio-cards">
    <div class="relatorio-card">
      <span class="icon"><i class="bi bi-clipboard-data"></i></span>
      <span class="info">Reservas <i class="bi bi-info-circle tooltip-i" title="Total de reservas no período."></i></span>
      <span class="valor"> <?= $total_reservas ?> </span>
    </div>
    <div class="relatorio-card">
      <span class="icon"><i class="bi bi-people-fill"></i></span>
      <span class="info">Clientes Únicos <i class="bi bi-info-circle tooltip-i" title="Total de clientes únicos no período."></i></span>
      <span class="valor"> <?= $total_clientes ?> </span>
    </div>
    <div class="relatorio-card mesas">
      <span class="icon"><i class="bi bi-grid-1x2"></i></span>
      <span class="info">Mesas Utilizadas <i class="bi bi-info-circle tooltip-i" title="Total de mesas utilizadas no período."></i></span>
      <span class="valor"> <?= $total_mesas ?> </span>
    </div>
    <div class="relatorio-card confirmadas">
      <span class="icon"><i class="bi bi-check-circle-fill"></i></span>
      <span class="info">Confirmadas <i class="bi bi-info-circle tooltip-i" title="Reservas confirmadas no período."></i></span>
      <span class="valor"> <?= $total_confirmadas ?> </span>
    </div>
    <div class="relatorio-card canceladas">
      <span class="icon"><i class="bi bi-x-circle-fill"></i></span>
      <span class="info">Canceladas <i class="bi bi-info-circle tooltip-i" title="Reservas canceladas no período."></i></span>
      <span class="valor"> <?= $total_canceladas ?> </span>
    </div>
    <div class="relatorio-card faturamento">
      <span class="icon"><i class="bi bi-cash-coin"></i></span>
      <span class="info">Faturamento Estimado <i class="bi bi-info-circle tooltip-i" title="Soma estimada de faturamento no período."></i></span>
      <span class="valor">€ <?= number_format($faturamento_total,2,',','.') ?> </span>
    </div>
  </div>
  <div class="relatorio-estatisticas">
    <div class="relatorio-estatistica">
      <span class="info">Faturamento Médio <i class="bi bi-info-circle tooltip-i" title="Faturamento médio por reserva."></i></span>
      <span class="valor">€ <?= number_format($ticket_medio,2,',','.') ?> </span>
    </div>
  </div>
</div>
<div class="relatorio-graficos">
  <div class="relatorio-grafico-card">
    <div class="grafico-titulo"><i class="bi bi-pie-chart-fill"></i> Estados das Reservas <i class="bi bi-info-circle tooltip-i" title="Proporção de estados das reservas."></i></div>
    <canvas id="graficoEstados" height="180" aria-label="Gráfico de pizza dos estados das reservas" role="img"></canvas>
    <?php if (count($estados) === 1 && isset($estados['Sem dados'])): ?>
      <div class="text-center text-muted mt-3">Sem dados para o período selecionado.</div>
    <?php endif; ?>
  </div>
  <div class="relatorio-grafico-card">
    <div class="grafico-titulo"><i class="bi bi-pie-chart"></i> Tipos de Evento <i class="bi bi-info-circle tooltip-i" title="Proporção de tipos de evento."></i></div>
    <canvas id="graficoEventos" height="180" aria-label="Gráfico de pizza dos tipos de evento" role="img"></canvas>
    <?php if (count($eventos) === 1 && isset($eventos['Sem dados'])): ?>
      <div class="text-center text-muted mt-3">Sem dados para o período selecionado.</div>
    <?php endif; ?>
  </div>
  <div class="relatorio-grafico-card">
    <div class="grafico-titulo"><i class="bi bi-bar-chart-fill"></i> Faturamento por Mês <i class="bi bi-info-circle tooltip-i" title="Faturamento estimado por mês."></i></div>
    <canvas id="graficoFaturamento" height="180" aria-label="Gráfico de barras do faturamento" role="img"></canvas>
    <?php if (count($faturamento_mes) === 1 && $faturamento_mes[0]['mes'] === 'Sem dados'): ?>
      <div class="text-center text-muted mt-3">Sem dados para o período selecionado.</div>
    <?php endif; ?>
  </div>
  <div class="relatorio-grafico-card">
    <div class="grafico-titulo"><i class="bi bi-graph-up"></i> Reservas por Mês <i class="bi bi-info-circle tooltip-i" title="Reservas totais por mês."></i></div>
    <canvas id="graficoReservasMes" height="180" aria-label="Gráfico de linhas das reservas por mês" role="img"></canvas>
    <?php if (count($reservas_mes) === 1 && $reservas_mes[0]['mes'] === 'Sem dados'): ?>
      <div class="text-center text-muted mt-3">Sem dados para o período selecionado.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Gráfico de Reservas (barras)
const reservasCtx = document.getElementById('reservasChart');
if (reservasCtx && <?= json_encode($reservas_mes[0]['mes']) ?> !== 'Sem dados') {
  const reservasChart = new Chart(reservasCtx, {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($reservas_mes, 'mes')) ?>, // Meses
      datasets: [
        {
          label: 'Confirmadas',
          data: <?= json_encode(array_column($reservas_mes, 'confirmadas')) ?>, // Reservas confirmadas por mês
          backgroundColor: 'rgba(75, 192, 192, 0.6)',
          borderColor: 'rgba(75, 192, 192, 1)',
          borderWidth: 1
        },
        {
          label: 'Canceladas',
          data: <?= json_encode(array_column($reservas_mes, 'canceladas')) ?>, // Reservas canceladas por mês
          backgroundColor: 'rgba(255, 99, 132, 0.6)',
          borderColor: 'rgba(255, 99, 132, 1)',
          borderWidth: 1
        }
      ]
    },
    options: {
      responsive: true,
      scales: {
        y: {
          beginAtZero: true // O eixo Y começa no zero
        }
      }
    }
  });
}

// Gráfico de Faturamento (linha)
const faturamentoCtx = document.getElementById('faturamentoChart');
if (faturamentoCtx && <?= json_encode($faturamento_mes[0]['mes']) ?> !== 'Sem dados') {
  const faturamentoChart = new Chart(faturamentoCtx, {
    type: 'line',
    data: {
      labels: <?= json_encode(array_column($faturamento_mes, 'mes')) ?>, // Meses
      datasets: [{
        label: 'Faturamento Estimado (€)',
        data: <?= json_encode(array_column($faturamento_mes, 'estimativa')) ?>, // Faturamento estimado por mês
        backgroundColor: 'rgba(233, 78, 27, 0.15)',
        borderColor: 'rgba(233, 78, 27, 1)',
        borderWidth: 3,
        tension: 0.3,
        pointBackgroundColor: 'rgba(233, 78, 27, 1)',
        pointRadius: 5,
        fill: true
      }]
    },
    options: {
      responsive: true,
      scales: {
        y: {
          beginAtZero: true // O eixo Y começa no zero
        }
      }
    }
  });
}
// Gráfico de pizza - Estados das reservas
const ctxEstados = document.getElementById('graficoEstados');
if (ctxEstados && !(<?= json_encode(array_keys($estados)) ?>.length === 1 && <?= json_encode(array_keys($estados)) ?>[0] === 'Sem dados')) {
  new Chart(ctxEstados, {
    type: 'pie',
    data: {
      labels: <?= json_encode(array_keys($estados)) ?>,
      datasets: [{
        data: <?= json_encode(array_values($estados)) ?>,
        backgroundColor: ['#198754','#f7b731','#e94e1b','#adb5bd','#0dcaf0','#6c757d','#bdbdbd'],
        borderWidth: 2
      }]
    },
    options: {
      plugins:{
        legend:{position:'bottom'},
        tooltip: {enabled: true, callbacks: {label: function(ctx){return ctx.label+': '+ctx.parsed+' ('+Math.round(ctx.parsed*100/ctx.chart._metasets[0].total)+'%)';}}}
      },
      animation: { animateScale: true }
    }
  });
}
// Gráfico de pizza - Tipos de evento
const ctxEventos = document.getElementById('graficoEventos');
if (ctxEventos && !(<?= json_encode(array_keys($eventos)) ?>.length === 1 && <?= json_encode(array_keys($eventos)) ?>[0] === 'Sem dados')) {
  new Chart(ctxEventos, {
    type: 'pie',
    data: {
      labels: <?= json_encode(array_keys($eventos)) ?>,
      datasets: [{
        data: <?= json_encode(array_values($eventos)) ?>,
        backgroundColor: ['#e94e1b','#f7b731','#198754','#adb5bd','#6c757d','#0dcaf0','#bdbdbd'],
        borderWidth: 2
      }]
    },
    options: {
      plugins:{
        legend:{position:'bottom'},
        tooltip: {enabled: true, callbacks: {label: function(ctx){return ctx.label+': '+ctx.parsed+' ('+Math.round(ctx.parsed*100/ctx.chart._metasets[0].total)+'%)';}}}
      },
      animation: { animateScale: true }
    }
  });
}
// Gráfico de barras - Faturamento por mês
const ctxFaturamento = document.getElementById('graficoFaturamento');
if (ctxFaturamento && <?= json_encode($faturamento_mes[0]['mes']) ?> !== 'Sem dados') {
  new Chart(ctxFaturamento, {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($faturamento_mes,'mes')) ?>,
      datasets: [{
        label: 'Faturamento (€)',
        data: <?= json_encode(array_map('floatval',array_column($faturamento_mes,'estimativa'))) ?>,
        backgroundColor: 'rgba(233,78,27,0.7)',
        borderRadius: 8,
        maxBarThickness: 38
      }]
    },
    options: {
      plugins: {legend: {display: false}},
      scales: {y: {beginAtZero: true}}
    }
  });
}
// Gráfico de linhas - Reservas por mês
const ctxReservasMes = document.getElementById('graficoReservasMes');
if (ctxReservasMes && <?= json_encode($reservas_mes[0]['mes']) ?> !== 'Sem dados') {
  new Chart(ctxReservasMes, {
    type: 'line',
    data: {
      labels: <?= json_encode(array_column($reservas_mes,'mes')) ?>,
      datasets: [{
        label: 'Reservas',
        data: <?= json_encode(array_map('intval',array_column($reservas_mes,'total'))) ?>,
        borderColor: '#e94e1b',
        backgroundColor: 'rgba(233,78,27,0.13)',
        tension: 0.3,
        fill: true,
        pointRadius: 5,
        pointHoverRadius: 8
      }]
    },
    options: {
      plugins: {legend: {display: false}},
      scales: {y: {beginAtZero: true, stepSize: 1, precision:0}}
    }
  });
}
</script>

<?php include 'includes/footer.php'; ?>