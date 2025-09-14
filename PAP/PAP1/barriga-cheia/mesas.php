<?php
// filepath: d:\xampp\htdocs\PAP\barriga-cheia\mesas.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
checkFuncionarioPermissao(['index.php']);

$page_title = 'Gestão de Mesas';
include 'includes/header.php';

$mesas = getMesas();

// Calcular totais
$total_mesas = count($mesas);
$ocupadas = 0;
foreach ($mesas as $mesa) {
  $result = $conn->query("SELECT COUNT(*) FROM reserva_mesa WHERE id_mesa = {$mesa['id_mesa']} AND data = CURDATE()");
  $row = $result->fetch_row();
  if ($row[0] > 0) $ocupadas++;
}
$livres = $total_mesas - $ocupadas;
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
    justify-content: space-between;
    align-items: center;
  }
  .card-title {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: .5px;
  }
  .btn-primary, .btn-outline-primary, .btn-outline-danger {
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
  .btn-outline-danger {
    color: var(--cor-cancelada);
    border-color: var(--cor-cancelada);
  }
  .btn-outline-danger:hover, .btn-outline-danger:focus {
    background: var(--cor-cancelada);
    color: #fff;
    border-color: var(--cor-cancelada);
  }
  .table thead th {
    background: var(--cor-tabela-header);
    color: var(--cor-principal);
    font-weight: 700;
    border-bottom: 2px solid #f7b73133;
    font-size: 1.05rem;
    letter-spacing: .3px;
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
  .badge.bg-danger {
    background: var(--cor-cancelada) !important;
    color: #fff !important;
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
  .mesa-ocupada-row {
    background: #ffeaea !important;
    color: #b0b0b0 !important;
  }
</style>

<div class="container mt-4 mb-3">
  <div style="display:flex;gap:2rem;flex-wrap:wrap;justify-content:center;">
    <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px rgba(233,78,27,0.07);padding:1.2rem 2.2rem;min-width:200px;text-align:center;">
      <div style="font-size:1.1rem;font-weight:700;color:var(--cor-principal);">Total de Mesas</div>
      <div style="font-size:2.1rem;font-weight:800;"><?= $total_mesas ?></div>
    </div>
    <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px rgba(233,78,27,0.07);padding:1.2rem 2.2rem;min-width:200px;text-align:center;">
      <div style="font-size:1.1rem;font-weight:700;color:#198754;">Mesas Livres</div>
      <div style="font-size:2.1rem;font-weight:800;"><?= $livres ?></div>
    </div>
    <div style="background:#fff;border-radius:1.1rem;box-shadow:0 2px 16px rgba(233,78,27,0.07);padding:1.2rem 2.2rem;min-width:200px;text-align:center;">
      <div style="font-size:1.1rem;font-weight:700;color:#e94e1b;">Mesas Ocupadas</div>
      <div style="font-size:2.1rem;font-weight:800;"><?= $ocupadas ?></div>
    </div>
  </div>
</div>

<!-- Busca rápida -->
<div class="container mb-3">
  <form method="get" style="max-width:420px;margin:0 auto;display:flex;gap:.7rem;">
    <input type="text" name="busca" class="form-control" placeholder="Buscar por número ou capacidade..." value="<?= htmlspecialchars($_GET['busca'] ?? '') ?>">
    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Buscar</button>
    <?php if (!empty($_GET['busca'])): ?>
      <a href="mesas.php" class="btn btn-outline-secondary" title="Limpar busca"><i class="bi bi-x-lg"></i></a>
    <?php endif; ?>
  </form>
</div>

<!-- Filtro de data para ver ocupação das mesas -->
<div class="container mb-3" style="max-width:420px;margin:0 auto;">
  <form id="formDataFiltro" style="display:flex;gap:.7rem;align-items:center;">
    <input type="date" name="data_filtro" id="dataFiltro" class="form-control" value="<?= htmlspecialchars($_GET['data'] ?? date('Y-m-d')) ?>">
    <button type="button" class="btn btn-outline-primary" id="btnFiltrarData"><i class="bi bi-calendar-event"></i> Ver Ocupação</button>
  </form>
  <div id="logOcupacao" style="margin-top:10px;font-size:0.95rem;color:#e94e1b;"></div>
</div>

<div class="data-card">
  <div class="card-header">
    <span><i class="bi bi-grid-1x2-fill me-2"></i>Mesas do Restaurante</span>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#novaMesaModal">
      <i class="bi bi-plus-lg me-1"></i> Adicionar Mesa
    </button>
  </div>
  <div class="card-body">
    <h2 class="mb-4">Mesas</h2>
    <div class="mb-3" style="text-align:right">
      <a href="imprimir_mesas.php" class="btn btn-outline-dark btn-sm" target="_blank">
        <i class="bi bi-printer me-1"></i> Imprimir
      </a>
      <a href="exportar_excel_mesas.php" class="btn btn-outline-dark btn-sm">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Exportar Excel
      </a>
      <a href="gerar_pdf_mesas.php" class="btn btn-warning btn-sm" style="color:#fff;background:#e94e1b;border:none;">
        <i class="bi bi-file-earmark-pdf me-1"></i> Gerar PDF
      </a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="tabelaMesas">
        <thead>
          <tr>
            <th>Número</th>
            <th>Capacidade</th>
            <th>Estado</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody id="tbodyMesas">
          <?php 
          // Filtro de busca
          $busca = $_GET['busca'] ?? '';
          // Desabilitar filtro de busca para garantir que todas as mesas aparecem
          ?>
          <?php 
          $data_filtro = $_GET['data'] ?? date('Y-m-d');
          foreach ($mesas as $mesa): 
            $result = $conn->query("
              SELECT COUNT(*) FROM reserva_mesa 
              WHERE id_mesa = {$mesa['id_mesa']} AND data = '$data_filtro'
            ");
            $row = $result->fetch_row();
            $ocupada = $row[0] > 0;
          ?>
            <tr data-id-mesa="<?= $mesa['id_mesa'] ?>">
              <td><?= $mesa['numero'] ?></td>
              <td><?= $mesa['capacidade'] ?> pessoas</td>
              <td>
                <span class="badge bg-<?= $ocupada ? 'danger' : 'success' ?> estado-mesa">
                  <?= $ocupada ? 'Ocupada' : 'Disponível' ?>
                </span>
              </td>
              <td>
                <div class="btn-group btn-group-sm">
                  <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editarMesaModal" 
                    data-id="<?= $mesa['id_mesa'] ?>" 
                    data-numero="<?= $mesa['numero'] ?>" 
                    data-capacidade="<?= $mesa['capacidade'] ?>">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <button class="btn btn-outline-danger btn-eliminar-mesa" data-id="<?= $mesa['id_mesa'] ?>">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Nova Mesa -->
<div class="modal fade" id="novaMesaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-plus-lg me-2"></i>Adicionar Nova Mesa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="formNovaMesa" action="adicionar-mesa.php" method="POST" novalidate>
        <div class="modal-body">
          <div id="alertNovaMesa" style="display:none;"></div>
          <div class="mb-3">
            <label class="form-label">Número da Mesa</label>
            <input type="number" class="form-control" name="numero" id="numeroMesa" required min="1">
          </div>
          <div class="mb-3">
            <label class="form-label">Capacidade</label>
            <input type="number" class="form-control" name="capacidade" id="capacidadeMesa" required min="1">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Adicionar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Editar Mesa -->
<div class="modal fade" id="editarMesaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Editar Mesa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="editar-mesa.php" method="POST">
        <input type="hidden" name="id" id="editMesaId">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Número da Mesa</label>
            <input type="number" class="form-control" name="numero" id="editMesaNumero" required min="1">
          </div>
          <div class="mb-3">
            <label class="form-label">Capacidade</label>
            <input type="number" class="form-control" name="capacidade" id="editMesaCapacidade" required min="1">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Preencher modal de edição com dados da mesa
document.getElementById('editarMesaModal').addEventListener('show.bs.modal', function (event) {
  var button = event.relatedTarget;
  document.getElementById('editMesaId').value = button.getAttribute('data-id');
  document.getElementById('editMesaNumero').value = button.getAttribute('data-numero');
  document.getElementById('editMesaCapacidade').value = button.getAttribute('data-capacidade');
});

// Eliminar mesa via AJAX
const eliminarBotoes = document.querySelectorAll('.btn-eliminar-mesa');
eliminarBotoes.forEach(btn => {
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    const id = this.getAttribute('data-id');
    if (!confirm('Tem a certeza que deseja eliminar esta mesa?')) return;
    fetch('eliminar-mesa.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'id=' + encodeURIComponent(id)
    })
    .then(res => res.json())
    .then(data => {
      if (data.status === 'OK') {
        // Remover linha da tabela
        this.closest('tr').remove();
        alert('Mesa eliminada com sucesso!');
      } else {
        alert(data.msg || 'Erro ao eliminar mesa.');
      }
    })
    .catch(() => alert('Erro ao eliminar mesa.'));
  });
});

// Feedback visual para formulário de nova mesa
const formNovaMesa = document.getElementById('formNovaMesa');
const alertNovaMesa = document.getElementById('alertNovaMesa');
formNovaMesa.addEventListener('submit', function(e) {
  let valid = true;
  alertNovaMesa.style.display = 'none';
  alertNovaMesa.innerHTML = '';
  const numero = document.getElementById('numeroMesa').value;
  const capacidade = document.getElementById('capacidadeMesa').value;
  if (!numero || numero < 1) {
    valid = false;
    alertNovaMesa.innerHTML += '<div class="alert alert-danger">O número da mesa deve ser maior que zero.</div>';
  }
  if (!capacidade || capacidade < 1) {
    valid = false;
    alertNovaMesa.innerHTML += '<div class="alert alert-danger">A capacidade deve ser maior que zero.</div>';
  }
  if (!valid) {
    alertNovaMesa.style.display = 'block';
    e.preventDefault();
  }
});

// Filtro de data para ver ocupação das mesas
const dataFiltro = document.getElementById('dataFiltro');
const btnFiltrarData = document.getElementById('btnFiltrarData');
const tbodyMesas = document.getElementById('tbodyMesas');

function atualizarEstadoMesasPorData(data) {
  fetch('api/mesas_ocupadas.php?data=' + encodeURIComponent(data))
    .then(res => res.json())
    .then(ocupadas => {
      // Extrair apenas os IDs das mesas ocupadas
      const idsOcupadas = ocupadas.map(item => item.id_mesa);
      const numerosOcupadas = ocupadas.map(item => item.numero);
      
      document.getElementById('logOcupacao').textContent = 'Mesas Ocupadas: ' + JSON.stringify(numerosOcupadas);
      
      let mesasVisiveis = [];
      document.querySelectorAll('#tbodyMesas tr').forEach(tr => {
        const idMesa = parseInt(tr.getAttribute('data-id-mesa'));
        mesasVisiveis.push(idMesa);
        const badge = tr.querySelector('.estado-mesa');
        if (idsOcupadas.includes(idMesa)) {
          badge.className = 'badge bg-danger estado-mesa';
          badge.textContent = 'Ocupada';
          tr.classList.add('mesa-ocupada-row');
        } else {
          badge.className = 'badge bg-success estado-mesa';
          badge.textContent = 'Disponível';
          tr.classList.remove('mesa-ocupada-row');
        }
      });
      // Removido aviso de mesas não visíveis
    })
    .catch(() => {
      document.getElementById('logOcupacao').textContent = 'Erro ao consultar ocupação das mesas para a data selecionada!';
      alert('Erro ao consultar ocupação das mesas para a data selecionada!');
    });
}

btnFiltrarData.addEventListener('click', function(e) {
  e.preventDefault();
  const data = dataFiltro.value;
  if (data) atualizarEstadoMesasPorData(data);
});
// Atualiza automaticamente ao mudar a data
if (dataFiltro) {
  dataFiltro.addEventListener('change', function() {
    if (this.value) atualizarEstadoMesasPorData(this.value);
  });
  // Atualiza ao carregar a página
  atualizarEstadoMesasPorData(dataFiltro.value);
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('formNovaMesa');
  if (form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(form);
      fetch(form.action, {
        method: 'POST',
        body: formData
      })
      .then(r => r.json())
      .then(data => {
        if (data.status === 'OK') {
          // Fechar modal (Bootstrap 5)
          if (window.bootstrap) {
            var modal = bootstrap.Modal.getInstance(document.getElementById('novaMesaModal'));
            if (modal) modal.hide();
          }
          // Modal customizado laranja
          mostrarModalMesaSucesso();
          // Opcional: atualizar lista de mesas
          setTimeout(() => { location.reload(); }, 1800);
        } else {
          document.getElementById('msgNovaMesa').innerHTML = '<div class="alert alert-danger">'+data.msg+'</div>';
        }
      })
      .catch(() => {
        document.getElementById('msgNovaMesa').innerHTML = '<div class="alert alert-danger">Erro ao adicionar mesa!</div>';
      });
    });
  }

  // Função para mostrar modal customizado laranja
  function mostrarModalMesaSucesso() {
    // Remover se já existir
    const old = document.getElementById('modalMesaSucesso');
    if (old) old.remove();
    // Overlay
    const overlay = document.createElement('div');
    overlay.id = 'modalMesaSucesso';
    overlay.style.position = 'fixed';
    overlay.style.top = 0;
    overlay.style.left = 0;
    overlay.style.width = '100vw';
    overlay.style.height = '100vh';
    overlay.style.background = 'rgba(0,0,0,0.45)';
    overlay.style.display = 'flex';
    overlay.style.alignItems = 'center';
    overlay.style.justifyContent = 'center';
    overlay.style.zIndex = 99999;
    // Modal box
    const box = document.createElement('div');
    box.style.background = '#fff8f3';
    box.style.border = '3px solid #e94e1b';
    box.style.borderRadius = '1.2rem';
    box.style.boxShadow = '0 8px 32px #e94e1b33';
    box.style.padding = '2.2rem 2.5rem 1.7rem 2.5rem';
    box.style.maxWidth = '95vw';
    box.style.width = '370px';
    box.style.position = 'relative';
    box.style.textAlign = 'center';
    // Botão fechar
    const btnClose = document.createElement('button');
    btnClose.innerHTML = '&times;';
    btnClose.style.position = 'absolute';
    btnClose.style.top = '12px';
    btnClose.style.right = '18px';
    btnClose.style.background = 'none';
    btnClose.style.border = 'none';
    btnClose.style.fontSize = '2rem';
    btnClose.style.color = '#e94e1b';
    btnClose.style.cursor = 'pointer';
    btnClose.setAttribute('aria-label', 'Fechar');
    btnClose.onclick = () => overlay.remove();
    // Mensagem
    const titulo = document.createElement('div');
    titulo.textContent = 'Mesa adicionada!';
    titulo.style.fontSize = '2.1rem';
    titulo.style.fontWeight = 'bold';
    titulo.style.color = '#e94e1b';
    titulo.style.marginBottom = '0.7rem';
    titulo.style.letterSpacing = '1px';
    const msg = document.createElement('div');
    msg.textContent = 'A mesa foi adicionada com sucesso.';
    msg.style.fontSize = '1.15rem';
    msg.style.color = '#e94e1b';
    msg.style.marginBottom = '1.2rem';
    // Montar
    box.appendChild(btnClose);
    box.appendChild(titulo);
    box.appendChild(msg);
    overlay.appendChild(box);
    document.body.appendChild(overlay);
    // Fechar ao clicar fora
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) overlay.remove();
    });
    // Fechar automático
    setTimeout(() => { overlay.remove(); }, 1500);
  }
});
</script>

<?php include 'includes/footer.php'; ?>