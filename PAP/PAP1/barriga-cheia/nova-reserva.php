<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
checkFuncionarioPermissao(['index.php']);
// Configuração da base de dados
$host = 'localhost';
$db   = 'i233336_SistemaReservas';
$user = 'i233336';
$pass = 'i233336';
$charset = 'utf8mb4';

session_start();

$error = '';
$success = '';
$nome = '';
$data = date('Y-m-d');
$hora = '12:00';
$n_pessoas = 1;
$email = '';
$telefone = '';
$nif = '';
$observacoes = '';
$evento = '';
$estado = 'Confirmada';
$id_cliente = null;
$id_mesas = [];

// Buscar eventos distintos já existentes
$eventos = [];
$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    $error = 'Erro de ligação à base de dados: ' . $mysqli->connect_error;
} else {
    $result = $mysqli->query("SELECT DISTINCT evento FROM reservas WHERE evento IS NOT NULL AND evento <> '' ORDER BY evento");
    $eventos_db = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $eventos_db[] = $row['evento'];
        }
    }
    $fixos = ['casual','batizados','aniversarios','empresa','casamentos'];
    $eventos = array_unique(array_merge($fixos, $eventos_db));
}

$mesas = [];
$total_mesas = 0;
$por_pagina = 10;
$pagina = isset($_POST['pagina']) ? max(1, intval($_POST['pagina'])) : (isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1);
$offset = ($pagina - 1) * $por_pagina;
$total_paginas = 1;
if (!$error) {
    $stmtTotal = $mysqli->query("SELECT COUNT(*) as total FROM mesas");
    if ($stmtTotal) {
        $rowTotal = $stmtTotal->fetch_assoc();
        $total_mesas = (int)$rowTotal['total'];
        $total_paginas = ceil($total_mesas / $por_pagina);
    }
    $stmt = $mysqli->prepare("SELECT * FROM mesas ORDER BY numero LIMIT ? OFFSET ?");
    if ($stmt) {
        $stmt->bind_param('ii', $por_pagina, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $mesas[] = $row;
        }
        $stmt->close();
    }
}

// --- PHP: Validação avançada de NIF e telefone ---
// Função para validar telefone móvel português
function validarTelefone_PT($telefone) {
    return preg_match('/^(9[1236]\d{7})$/', $telefone);
}

// Verificar se o limite de reservas para o dia foi atingido
function limiteReservasAtingido($conn, $data) {
    $stmt = $conn->prepare("SELECT SUM(n_pessoas) FROM reservas WHERE data = ? AND estado IN ('Pendente','Confirmada','em verificação')");
    $stmt->bind_param('s', $data);
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    return ($total >= 276);
}

// Função para verificar conflito de eventos especiais
function conflitoEventoEspecial($conn, $data, $hora_inicio, $n_evento, $id_reserva_atual = null) {
    // Primeiro, verificar se já existe algum evento especial neste dia
    $sql = "SELECT evento FROM reservas WHERE data = ? AND evento != 'casual' AND estado IN ('Pendente','Confirmada','em verificação')";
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

// Função para verificar se o horário é permitido
function horarioPermitido($data, $hora) {
    $dia_semana = date('w', strtotime($data)); // 0=domingo, 6=sábado
    if ($dia_semana == 6) { // Sábado
        return ($hora >= '19:30' && $hora <= '23:59');
    } elseif ($dia_semana == 0) { // Domingo
        return ($hora >= '12:00' && $hora <= '17:00');
    }
    return false;
}

// Preservar dados do formulário se vierem via POST (mudança de página)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? $nome);
    $data = $_POST['data'] ?? $data;
    $hora = $_POST['hora'] ?? $hora;
    $n_pessoas = intval($_POST['n_pessoas'] ?? $n_pessoas);
    $email = trim($_POST['email'] ?? $email);
    $telefone = trim($_POST['telefone'] ?? $telefone);
    $nif = trim($_POST['nif'] ?? $nif);
    $observacoes = trim($_POST['observacoes'] ?? $observacoes);
    $evento = $_POST['evento'] ?? '';
    
    // Se não há página especificada, é uma submissão real do formulário
    if (!isset($_POST['pagina'])) {
        $estado = 'Confirmada';

        if (!$nome || !$data || !$hora || !$n_pessoas || !$email || !$telefone || !$nif) {
            $error = 'Preencha todos os campos obrigatórios!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Insira um email válido!';
        } elseif (!preg_match('/^\d{9}$/', $telefone)) {
            $error = 'O telefone deve ter exatamente 9 números.';
        } elseif (!preg_match('/^\d{9}$/', $nif)) {
            $error = 'O NIF deve ter exatamente 9 dígitos.';
        } elseif (limiteReservasAtingido($mysqli, $data)) {
            $error = 'Limite máximo de pessoas para este dia atingido (276). Não é possível criar novas reservas para este dia.';
        } elseif (conflitoEventoEspecial($mysqli, $data, $hora, $evento)) {
            $error = 'Não é possível fazer esta reserva. Se já existe um evento especial (casamento, batizado, aniversário ou empresa) neste dia, não podem ser feitas mais reservas. Se está a tentar fazer um evento especial, não pode haver outras reservas neste dia.';
        } elseif (!horarioPermitido($data, $hora)) {
            $error = 'Só é possível reservar aos sábados das 19:30 às 00:00 e aos domingos das 12:00 às 17:00.';
        }
        // Aviso de lotação máxima por horário
        $stmt = $mysqli->prepare("SELECT SUM(n_pessoas) FROM reservas WHERE data = ? AND hora = ? AND estado IN ('Pendente','Confirmada','em verificação')");
        $stmt->bind_param('ss', $data, $hora);
        $stmt->execute();
        $stmt->bind_result($total_horario);
        $stmt->fetch();
        $stmt->close();
        if ($total_horario >= 276) {
            $error = 'Lotação máxima atingida para este horário. Escolha outro horário.';
        }
        else {
            // Verifica se cliente já existe
            $stmtC = $mysqli->prepare("SELECT id_cliente FROM clientes WHERE email = ? LIMIT 1");
            if ($stmtC) {
                $stmtC->bind_param('s', $email);
                $stmtC->execute();
                $stmtC->bind_result($id_cliente);
                $stmtC->fetch();
                $stmtC->close();
            }
            if (empty($id_cliente)) {
                $stmtC = $mysqli->prepare("INSERT INTO clientes (nome, telefone, email) VALUES (?, ?, ?)");
                if ($stmtC) {
                    $stmtC->bind_param('sss', $nome, $telefone, $email);
                    $stmtC->execute();
                    $id_cliente = $mysqli->insert_id;
                    $stmtC->close();
                }
            } else {
                $stmtC = $mysqli->prepare("UPDATE clientes SET nome = ?, telefone = ? WHERE id_cliente = ?");
                if ($stmtC) {
                    $stmtC->bind_param('ssi', $nome, $telefone, $id_cliente);
                    $stmtC->execute();
                    $stmtC->close();
                }
            }
            // Atribuição automática de mesas
            $id_mesas = [];
            $mesas_disp = [];
            $stmt = $mysqli->prepare("SELECT * FROM mesas m WHERE m.id_mesa NOT IN (SELECT id_mesa FROM reserva_mesa WHERE data = ?) ORDER BY capacidade ASC");
            $stmt->bind_param('s', $data);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $mesas_disp[] = $row;
            }
            $stmt->close();
            $cap_sum = 0;
            foreach ($mesas_disp as $mesa) {
                $id_mesas[] = $mesa['id_mesa'];
                $cap_sum += $mesa['capacidade'];
                if ($cap_sum >= $n_pessoas) break;
            }
            if ($cap_sum < $n_pessoas) {
                $error = 'Não há mesas disponíveis suficientes para acomodar o número de pessoas nesta data.';
            }
            if (!$error) {
                $stmt = $mysqli->prepare("INSERT INTO reservas (id_cliente, n_pessoas, data, hora, nif, evento, estado, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('iississs', $id_cliente, $n_pessoas, $data, $hora, $nif, $evento, $estado, $observacoes);
                    $stmt->execute();
                    $id_reserva = $mysqli->insert_id;
                    $stmt->close();
                    $stmt2 = $mysqli->prepare("INSERT INTO reserva_mesa (id_reserva, id_mesa, data) VALUES (?, ?, ?)");
                    if ($stmt2) {
                        foreach ($id_mesas as $id_mesa) {
                            $stmt2->bind_param('iis', $id_reserva, $id_mesa, $data);
                            $stmt2->execute();
                        }
                        $stmt2->close();
                    }
                    header('Location: reservas.php');
                    exit;
                } else {
                    $error = 'Erro ao criar reserva: ' . $mysqli->error;
                }
            }
        }
    } else {
        // É apenas uma mudança de página, preservar mesas selecionadas
        $id_mesas = isset($_POST['id_mesa']) ? $_POST['id_mesa'] : [];
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Nova Reserva</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body {
      background: #fff8f3;
      font-family: 'Segoe UI', Arial, sans-serif;
    }
    .container {
      max-width: 650px;
      margin: 40px auto;
    }
    .form-section {
      background: #fff;
      border-radius: 1rem;
      box-shadow: 0 2px 10px #e94e1b11;
      padding: 2rem 2.2rem;
      margin-bottom: 2rem;
      border: 1.5px solid #ffe0c2;
    }
    .form-section-title {
      font-size: 1.15rem;
      font-weight: 700;
      color: #e94e1b;
      margin-bottom: 1.1rem;
      letter-spacing: 0.2px;
      display: flex;
      align-items: center;
      gap: .5rem;
    }
    .mesa-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 1rem;
      margin-bottom: 1.1rem;
      max-width: 100%;
      overflow-x: auto;
      box-sizing: border-box;
      padding-bottom: 0.5rem;
    }
    @media (max-width: 900px) {
      .mesa-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
      .mesa-grid { grid-template-columns: 1fr; }
    }
    .mesa-card {
      background: #fff6ed;
      border-radius: 0.6rem;
      box-shadow: 0 1px 4px #e94e1b11;
      border: 1.5px solid #ffd6b0;
      padding: 1rem .5rem .7rem .5rem;
      text-align: center;
      transition: box-shadow .13s, border .13s, background .13s;
      position: relative;
      min-height: 90px;
      cursor: pointer;
      user-select: none;
      font-size: 1.05rem;
      font-weight: 600;
      color: #e94e1b;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }
    .mesa-card:hover:not(.mesa-ocupada) {
      box-shadow: 0 4px 16px #e94e1b22;
      border-color: #e94e1b;
      background: #fff0e0;
    }
    .mesa-card.mesa-selecionada {
      background: #e94e1b;
      color: white;
      border-color: #e94e1b;
    }
    .mesa-card.mesa-selecionada .mesa-num,
    .mesa-card.mesa-selecionada .badge,
    .mesa-card.mesa-selecionada .estado {
      color: white;
    }
    .mesa-card input[type="checkbox"] {
      position: absolute;
      top: 10px;
      left: 10px;
      transform: scale(1.1);
      accent-color: #e94e1b;
      cursor: pointer;
    }
    .mesa-card .mesa-num {
      font-size: 1.1rem;
      font-weight: 700;
      color: #e94e1b;
      margin-bottom: .2rem;
      display: block;
    }
    .mesa-card .badge {
      border-radius: 1rem;
      font-size: .97rem;
      padding: .32em .8em;
      font-weight: 600;
      margin-bottom: .2rem;
    }
    .mesa-card .estado {
      font-size: .9rem;
      color: #666;
    }
    .mesa-card.mesa-ocupada {
      background: #f8d7da;
      border-color: #f5c6cb;
      color: #721c24;
      cursor: not-allowed;
    }
    .mesa-card.mesa-ocupada .mesa-num,
    .mesa-card.mesa-ocupada .badge,
    .mesa-card.mesa-ocupada .estado {
      color: #721c24;
    }
    .mesa-card.mesa-ocupada input[type="checkbox"] {
      cursor: not-allowed;
    }

  </style>
</head>
<body>
  <div class="container">
    <div class="text-center mb-4">
      <img src="assets/img/logo_barriga.png" alt="Logo Barriga Cheia" style="max-width:140px;max-height:90px;display:inline-block;">
    </div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <a href="index.php" class="btn btn-outline-secondary" style="border-radius:2rem;font-weight:600;">
        <i class="bi bi-arrow-left"></i> Voltar ao Início
      </a>
      <span></span>
    </div>
    
    <?php if ($error): ?>
      <div class="alert alert-danger text-center fw-bold mb-3" style="font-size:1.1rem;"> <?= htmlspecialchars($error) ?> </div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success text-center fw-bold mb-3" style="font-size:1.1rem;"> <?= htmlspecialchars($success) ?> </div>
    <?php endif; ?>
    <h2 class="mb-4 text-center fw-bold" style="color:#e94e1b;font-size:2.3rem;letter-spacing:1px;text-shadow:0 2px 8px #e94e1b22;font-family:'Segoe UI',Arial,sans-serif;">Nova Reserva</h2>
    <form method="post" class="form-section">
      <div class="form-section-title">Dados da Reserva</div>
      <div class="row mb-3">
        <div class="col-md-6 mb-3">
          <label class="form-label">Nome</label>
          <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($nome) ?>" required>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Data</label>
          <input type="date" name="data" class="form-control" value="<?= htmlspecialchars($data) ?>" min="<?= date('Y-m-d') ?>" required>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6 mb-3">
          <label class="form-label">Hora</label>
          <select name="hora" id="hora" class="form-select" required>
            <option value="">Escolha a hora</option>
            <!-- Opções serão preenchidas via JS -->
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Nº Pessoas</label>
          <input type="number" name="n_pessoas" class="form-control" min="1" max="276" value="<?= htmlspecialchars($n_pessoas) ?>" required>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Telefone</label>
        <input type="number" name="telefone" id="telefone" class="form-control" value="<?= htmlspecialchars($telefone) ?>" required title="O telefone deve ter 9 números">
      </div>
      <div class="mb-3">
        <label class="form-label">NIF</label>
        <input type="number" name="nif" id="nif" class="form-control" value="<?= htmlspecialchars($nif) ?>" required pattern="\d{9}" maxlength="9" minlength="9" title="O NIF deve ter exatamente 9 dígitos" oninput="validarNIF(this);">
      </div>
      <div class="mb-3">
        <label class="form-label">Evento</label>
        <select name="evento" class="form-select">
          <option value="">-- Nenhum --</option>
          <?php foreach ($eventos as $ev): ?>
            <option value="<?= htmlspecialchars($ev) ?>" <?= (isset($_POST['evento']) && $_POST['evento'] == $ev) ? 'selected' : '' ?>>
              <?= htmlspecialchars(ucfirst($ev)) ?>
            </option>
          <?php endforeach; ?>
          <?php if (!empty($_POST['evento']) && !in_array($_POST['evento'], $eventos)): ?>
            <option value="<?= htmlspecialchars($_POST['evento']) ?>" selected><?= htmlspecialchars($_POST['evento']) ?></option>
          <?php endif; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Observações</label>
        <textarea name="observacoes" class="form-control" rows="2" placeholder="Observações adicionais"><?= htmlspecialchars($observacoes) ?></textarea>
      </div>
      <div class="form-section-title">Escolha a(s) Mesa(s)</div>
      <div id="mesa-feedback" class="alert alert-success text-center fw-bold mb-3" style="display:none; font-size:1.05rem;">Mesa adicionada com sucesso!</div>
      <div class="mesa-grid" style="width:100%;overflow-x:auto;" id="mesa-grid">
        <?php if (count($mesas) === 0): ?>
          <div class="text-center text-muted w-100" style="grid-column: 1 / -1; padding: 2rem 0; font-size:1.1rem;">
            Nenhuma mesa disponível para esta data.
          </div>
        <?php else: ?>
          <?php foreach ($mesas as $mesa): ?>
            <label class="mesa-card" data-id-mesa="<?= $mesa['id_mesa'] ?>">
              <input type="checkbox" name="id_mesa[]" value="<?= $mesa['id_mesa'] ?>" <?= (isset($id_mesas) && in_array($mesa['id_mesa'], $id_mesas)) ? 'checked' : '' ?>>
              <span class="mesa-num">Mesa <?= $mesa['numero'] ?></span>
              <span class="badge"><?= $mesa['capacidade'] ?> pessoas</span>
              <span class="estado">Disponível</span>
            </label>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php if ($total_paginas > 1): ?>
        <nav>
          <ul class="pagination justify-content-center mt-3">
            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
              <li class="page-item <?= $i == $pagina ? 'active' : '' ?>">
                <a class="page-link" href="#" onclick="mudarPagina(<?= $i ?>); return false;"><?= $i ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
      <small class="text-muted">Pode selecionar mais do que uma mesa.</small>
      <div class="d-flex justify-content-end gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-circle me-1"></i>Criar Reserva
        </button>
        <a href="index.php" class="btn btn-secondary">
          <i class="bi bi-x-circle me-1"></i>Cancelar
        </a>
      </div>
    </form>
  </div>
  <script>
    // Função para mudar página preservando dados do formulário
    function mudarPagina(novaPagina) {
      // Criar um formulário temporário para enviar os dados
      const form = document.querySelector('form');
      const formData = new FormData(form);
      
      // Adicionar a nova página
      formData.append('pagina', novaPagina);
      
      // Criar um formulário temporário e enviar
      const tempForm = document.createElement('form');
      tempForm.method = 'POST';
      tempForm.action = window.location.pathname;
      
      // Adicionar todos os campos do formulário
      for (let [key, value] of formData.entries()) {
        if (key === 'id_mesa[]') {
          // Para checkboxes múltiplos, adicionar cada valor
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = key;
          input.value = value;
          tempForm.appendChild(input);
        } else {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = key;
          input.value = value;
          tempForm.appendChild(input);
        }
      }
      
      // Adicionar o formulário ao DOM e enviar
      document.body.appendChild(tempForm);
      tempForm.submit();
    }
    
    // Função para gerar opções de hora válidas
    function gerarOpcoesHora(diaSemana, dataSelecionada) {
      let opcoes = [];
      let agora = new Date();
      let hojeStr = agora.toISOString().slice(0,10);
      let isHoje = false;
      if (dataSelecionada) {
        // dataSelecionada é yyyy-mm-dd
        isHoje = dataSelecionada === hojeStr;
      }
      if (diaSemana === 6) { // Sábado: 19:30 - 00:00
        let h = 19, m = 30;
        while (h < 24) {
          let hora = (h < 10 ? '0' : '') + h + ':' + (m === 0 ? '00' : '30');
          // Se for hoje, só mostra horários >= agora
          if (!isHoje || (isHoje && (h > agora.getHours() || (h === agora.getHours() && m >= (agora.getMinutes() < 30 ? 0 : 30))))) {
            opcoes.push(hora);
          }
          m += 30;
          if (m === 60) { h++; m = 0; }
        }
      } else if (diaSemana === 0) { // Domingo: 12:00 - 17:00
        let h = 12, m = 0;
        while (h < 17 || (h === 17 && m === 0)) {
          let hora = (h < 10 ? '0' : '') + h + ':' + (m === 0 ? '00' : '30');
          if (!isHoje || (isHoje && (h > agora.getHours() || (h === agora.getHours() && m >= (agora.getMinutes() < 30 ? 0 : 30))))) {
            opcoes.push(hora);
          }
          m += 30;
          if (m === 60) { h++; m = 0; }
        }
      }
      return opcoes;
    }

    document.addEventListener('DOMContentLoaded', function() {
      // Substituir input de hora por select
      const dataInput = document.querySelector('input[name="data"]');
      const horaSelect = document.getElementById('hora');
      if (dataInput && horaSelect) {
        function atualizarHoras() {
          horaSelect.innerHTML = '<option value="">Escolha a hora</option>';
          if (!dataInput.value) return;
          const data = new Date(dataInput.value);
          const diaSemana = data.getDay();
          const opcoes = gerarOpcoesHora(diaSemana, dataInput.value);
          opcoes.forEach(function(hora) {
            const opt = document.createElement('option');
            opt.value = hora;
            opt.textContent = hora;
            horaSelect.appendChild(opt);
          });
        }
        dataInput.addEventListener('change', atualizarHoras);
        if (dataInput.value) atualizarHoras();
      }

      // Marcar mesas previamente selecionadas
      document.addEventListener('DOMContentLoaded', function() {
        const mesasSelecionadas = <?= json_encode(isset($id_mesas) ? $id_mesas : []) ?>;
        mesasSelecionadas.forEach(function(idMesa) {
          const checkbox = document.querySelector(`input[name="id_mesa[]"][value="${idMesa}"]`);
          if (checkbox) {
            checkbox.checked = true;
            checkbox.closest('.mesa-card').classList.add('mesa-selecionada');
          }
        });
      });
      
      // Atualizar visual das mesas quando selecionadas
      document.addEventListener('change', function(e) {
        if (e.target.name === 'id_mesa[]') {
          const mesaCard = e.target.closest('.mesa-card');
          if (e.target.checked) {
            mesaCard.classList.add('mesa-selecionada');
          } else {
            mesaCard.classList.remove('mesa-selecionada');
          }
        }
      });
      
      // NOVO: Atualizar mesas ocupadas ao mudar a data
      function atualizarMesasOcupadas() {
        const data = dataInput.value;
        if (!data) return;
        fetch('api/mesas_ocupadas.php?data=' + encodeURIComponent(data))
          .then(resp => resp.json())
          .then(ocupadas => {
            document.querySelectorAll('.mesa-card').forEach(function(card) {
              const id = parseInt(card.getAttribute('data-id-mesa'));
              const checkbox = card.querySelector('input[type="checkbox"]');
              if (ocupadas.includes(id)) {
                card.classList.add('mesa-ocupada');
                checkbox.disabled = true;
                checkbox.checked = false;
                card.querySelector('.estado').textContent = 'Ocupada';
              } else {
                card.classList.remove('mesa-ocupada');
                checkbox.disabled = false;
                card.querySelector('.estado').textContent = 'Disponível';
              }
            });
          })
          .catch(error => {
            console.error('Erro ao verificar mesas ocupadas:', error);
          });
      }

      // Atualizar mesas ocupadas quando a data mudar
      if (dataInput) {
        dataInput.addEventListener('change', atualizarMesasOcupadas);
        if (dataInput.value) atualizarMesasOcupadas();
      }
    });

    document.getElementById("telefone").addEventListener("input", function () {
      if (this.value.length > 9) {
        this.value = this.value.slice(0, 9);
      }
    });

    // Função para validar NIF - exatamente 9 dígitos
    function validarNIF(input) {
      // Remover caracteres não numéricos
      input.value = input.value.replace(/[^0-9]/g, '');
      
      // Limitar a exatamente 9 dígitos
      if (input.value.length > 9) {
        input.value = input.value.slice(0, 9);
      }
      
      // Validar se tem exatamente 9 dígitos
      if (input.value.length > 0 && input.value.length !== 9) {
        input.setCustomValidity('O NIF deve ter exatamente 9 dígitos');
      } else {
        input.setCustomValidity('');
      }
    }
  </script>
</body>
</html> 