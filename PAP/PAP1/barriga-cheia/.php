<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
checkFuncionarioPermissao(['index.php']);

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT r.*, c.nome as cliente_nome, c.email as cliente_email, c.telefone as cliente_telefone FROM reservas r LEFT JOIN clientes c ON r.id_cliente = c.id_cliente WHERE r.id_reserva = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$reserva = $result->fetch_assoc();

if (!$reserva) {
    echo "Reserva não encontrada!";
    exit;
}

// Buscar eventos
$result = $conn->query("SELECT DISTINCT evento FROM reservas WHERE evento IS NOT NULL AND evento <> '' ORDER BY evento");
$eventos_db = [];
while ($row = $result->fetch_assoc()) {
    $eventos_db[] = $row['evento'];
}
$fixos = ['casual','batizados','aniversarios','empresa','casamentos'];
$eventos = array_unique(array_merge($fixos, $eventos_db));

// Buscar mesas já associadas
$result = $conn->query("SELECT id_mesa FROM reserva_mesa WHERE id_reserva = " . intval($id));
$mesas_reserva = [];
while ($row = $result->fetch_assoc()) {
    $mesas_reserva[] = $row['id_mesa'];
}

// Inicializar variáveis
$nome = $reserva['cliente_nome'] ?? '';
$data = $reserva['data'] ?? '';
$hora = $reserva['hora'] ?? '';
$n_pessoas = $reserva['n_pessoas'] ?? 0;
$evento = $reserva['evento'] ?? '';
$estado = $reserva['estado'] ?? 'Pendente';
$email = $reserva['cliente_email'] ?? '';
$telefone = $reserva['cliente_telefone'] ?? '';
$nif = $reserva['nif'] ?? '';
$observacoes = $reserva['observacoes'] ?? '';
$id_mesas = $mesas_reserva;
$erro = '';

// Processar POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? $nome);
    $data = $_POST['data'] ?? $data;
    $hora = $_POST['hora'] ?? $hora;
    $n_pessoas = intval($_POST['n_pessoas'] ?? $n_pessoas);
    $evento = $_POST['evento'] ?? $evento;
    $estado = $_POST['estado'] ?? $estado;
    $email = trim($_POST['email'] ?? $email);
    $telefone = trim($_POST['telefone'] ?? $telefone);
    $nif = trim($_POST['nif'] ?? $nif);
    $observacoes = trim($_POST['observacoes'] ?? $observacoes);
    
    if (!isset($_POST['pagina'])) {
        $id_mesas = $_POST['id_mesa'] ?? [];
        
        // Validação básica
        if (!$nome || !$data || !$hora || !$n_pessoas || !$email || !$nif) {
            $erro = 'Preencha todos os campos obrigatórios!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Insira um email válido!';
        } elseif (!preg_match('/^\d{9}$/', $telefone)) {
            $erro = 'O telefone deve ter exatamente 9 números.';
        } elseif (!preg_match('/^\d{9}$/', $nif)) {
            $erro = 'O NIF deve ter exatamente 9 dígitos.';
        } elseif ($n_pessoas < 1 || $n_pessoas > 276) {
            $erro = 'O número de pessoas deve ser entre 1 e 276.';
        } else {
            // Verificar se é sábado ou domingo
            $diaSemana = date('w', strtotime($data));
            if ($diaSemana < 6 && $diaSemana > 0) {
                $erro = 'Só é possível reservar aos sábados e domingos!';
            } else {
                // Verificar conflito de eventos especiais
                $stmt_evento = $conn->prepare("SELECT evento FROM reservas WHERE data = ? AND evento IN ('casamentos', 'batizados', 'aniversarios', 'empresa') AND estado IN ('Pendente', 'Confirmada', 'em verificação') AND id_reserva != ?");
                $stmt_evento->bind_param('si', $data, $id);
                $stmt_evento->execute();
                $result_evento = $stmt_evento->get_result();
                
                $eventos_especiais = [];
                while ($row = $result_evento->fetch_assoc()) {
                    $eventos_especiais[] = $row['evento'];
                }
                $stmt_evento->close();
                
                if (!empty($eventos_especiais)) {
                    $erro = 'Não é possível fazer esta reserva. Já existe um evento especial (casamento, batizado, aniversário ou empresa) marcado para esta data. Apenas reservas "casual" são permitidas em dias que já tenham reservas.';
                } else {
                // Procurar cliente pelo email
                $stmtC = $conn->prepare("SELECT id_cliente FROM clientes WHERE email = ? LIMIT 1");
                $stmtC->bind_param('s', $email);
                $stmtC->execute();
                $stmtC->bind_result($id_cliente);
                $stmtC->fetch();
                $stmtC->close();
                
                if (!$id_cliente) {
                    // Criar novo cliente
                    $stmtC = $conn->prepare("INSERT INTO clientes (nome, telefone, email, nif) VALUES (?, ?, ?, ?)");
                    $stmtC->bind_param('ssss', $nome, $telefone, $email, $nif);
                    $stmtC->execute();
                    $id_cliente = $conn->insert_id;
                    $stmtC->close();
                } else {
                    // Atualizar nome, telefone e nif do cliente existente
                    $stmtC = $conn->prepare("UPDATE clientes SET nome = ?, telefone = ?, nif = ? WHERE id_cliente = ?");
                    $stmtC->bind_param('sssi', $nome, $telefone, $nif, $id_cliente);
                    $stmtC->execute();
                    $stmtC->close();
                }

                // Impedir reservas duplicadas para o mesmo cliente, data e hora (exceto a própria)
                $stmt = $conn->prepare("SELECT COUNT(*) FROM reservas WHERE id_cliente = ? AND data = ? AND hora = ? AND id_reserva != ?");
                $stmt->bind_param('issi', $id_cliente, $data, $hora, $id);
                $stmt->execute();
                $stmt->bind_result($existe);
                $stmt->fetch();
                $stmt->close();
                if ($existe > 0) {
                    $erro = 'Já existe uma reserva para este cliente nesta data e hora.';
                } else {
                    // Verificar conflito de mesas ocupadas
                    if (!empty($id_mesas)) {
                        $mesas_ocupadas = [];
                        foreach ($id_mesas as $id_mesa) {
                            $stmtO = $conn->prepare("SELECT COUNT(*) FROM reserva_mesa rm JOIN reservas r ON r.id_reserva = rm.id_reserva WHERE rm.id_mesa = ? AND rm.data = ? AND r.estado IN ('Pendente', 'Confirmada') AND rm.id_reserva != ?");
                            $stmtO->bind_param('isi', $id_mesa, $data, $id);
                            $stmtO->execute();
                            $stmtO->bind_result($ocupada);
                            $stmtO->fetch();
                            $stmtO->close();
                            
                            if ($ocupada > 0) {
                                // Buscar número da mesa
                                $stmtM = $conn->prepare("SELECT numero FROM mesas WHERE id_mesa = ?");
                                $stmtM->bind_param('i', $id_mesa);
                                $stmtM->execute();
                                $stmtM->bind_result($numero_mesa);
                                $stmtM->fetch();
                                $stmtM->close();
                                $mesas_ocupadas[] = $numero_mesa;
                            }
                        }
                        
                        if (!empty($mesas_ocupadas)) {
                            $erro = 'As seguintes mesas estão ocupadas para esta data: ' . implode(', ', $mesas_ocupadas);
                        }
                    }
                    
                    if (empty($erro)) {
                    // Atualizar a reserva
                    $stmt = $conn->prepare("UPDATE reservas SET id_cliente=?, n_pessoas=?, data=?, hora=?, nif=?, evento=?, estado=?, observacoes=? WHERE id_reserva=?");
                    $stmt->bind_param('iissssssi', $id_cliente, $n_pessoas, $data, $hora, $nif, $evento, $estado, $observacoes, $id);
                    if ($stmt->execute()) {
                        // Atualiza as mesas associadas
                        $stmtDel = $conn->prepare("DELETE FROM reserva_mesa WHERE id_reserva=?");
                        $stmtDel->bind_param('i', $id);
                        $stmtDel->execute();
                        $stmtDel->close();
                        
                        $stmt2 = $conn->prepare("INSERT INTO reserva_mesa (id_reserva, id_mesa, data) VALUES (?, ?, ?)");
                        foreach ($id_mesas as $id_mesa) {
                            $stmt2->bind_param('iis', $id, $id_mesa, $data);
                            $stmt2->execute();
                        }
                        $stmt2->close();
                        
                        // Mensagem de sucesso
                        $sucesso = 'Reserva atualizada com sucesso!';
                        // Redirecionar após 2 segundos
                        echo "<script>
                            alert('Reserva atualizada com sucesso!');
                            window.location.href = 'reservas.php';
                        </script>";
                        exit;
                    } else {
                        $erro = "Erro ao atualizar reserva!";
                    }
                                            $stmt->close();
                    }
                }
            }
        }
    } else {
        $id_mesas = isset($_POST['id_mesa']) ? $_POST['id_mesa'] : $mesas_reserva;
    }
}

// Paginação simples
$por_pagina = 10;
$pagina = isset($_POST['pagina']) ? max(1, intval($_POST['pagina'])) : (isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1);
$offset = ($pagina - 1) * $por_pagina;

$result = $conn->query("SELECT COUNT(*) FROM mesas");
$total_mesas = $result->fetch_row()[0];
$total_paginas = ceil($total_mesas / $por_pagina);

$mesas = [];
$stmt = $conn->prepare("SELECT * FROM mesas ORDER BY numero LIMIT ? OFFSET ?");
$stmt->bind_param('ii', $por_pagina, $offset);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $mesas[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Editar Reserva</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background: #fff8f3; font-family: 'Segoe UI', Arial, sans-serif; }
    .container { max-width: 650px; margin: 40px auto; }
    .form-section {
      background: #fff; border-radius: 1rem; box-shadow: 0 2px 10px #e94e1b11;
      padding: 2rem 2.2rem; margin-bottom: 2rem; border: 1.5px solid #ffe0c2;
    }
    .mesa-grid {
      display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem;
      margin-bottom: 1.1rem; max-width: 100%; overflow-x: auto;
    }
    @media (max-width: 900px) { .mesa-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 600px) { .mesa-grid { grid-template-columns: 1fr; } }
    .mesa-card {
      background: #fff6ed; border-radius: 0.6rem; box-shadow: 0 1px 4px #e94e1b11;
      border: 1.5px solid #ffd6b0; padding: 1rem .5rem .7rem .5rem;
      text-align: center; transition: box-shadow .13s, border .13s, background .13s;
      position: relative; min-height: 90px; cursor: pointer; user-select: none;
      font-size: 1.05rem; font-weight: 600; color: #e94e1b;
      display: flex; flex-direction: column; align-items: center; justify-content: center;
    }
    .mesa-card:hover:not(.mesa-ocupada) {
      box-shadow: 0 4px 16px #e94e1b22; border-color: #e94e1b; background: #fff0e0;
    }
    .mesa-card input[type="checkbox"] {
      position: absolute; top: 10px; left: 10px; transform: scale(1.1);
      accent-color: #e94e1b; cursor: pointer;
    }
    .mesa-card.mesa-selecionada {
      background: #e94e1b; color: white; border-color: #e94e1b;
    }
    .mesa-card.mesa-selecionada .mesa-num,
    .mesa-card.mesa-selecionada .badge,
    .mesa-card.mesa-selecionada .estado {
      color: white;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="text-center mb-4">
      <img src="assets/img/logo_barriga.png" alt="Logo Barriga Cheia" style="max-width:140px;max-height:90px;display:inline-block;">
    </div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <a href="reservas.php" class="btn btn-outline-secondary" style="border-radius:2rem;font-weight:600;">
        <i class="bi bi-arrow-left"></i> Voltar às Reservas
      </a>
      <span></span>
    </div>

    <?php if ($erro): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>
    <?php if (isset($sucesso)): ?>
      <div class="alert alert-success"><?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="form-section">
        <div class="form-section-title">
          <i class="bi bi-person-circle"></i>Dados da Reserva
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Nome</label>
            <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($nome) ?>" required>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Data</label>
            <input type="date" id="data" name="data" class="form-control" value="<?= htmlspecialchars($data) ?>" min="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Hora</label>
            <select name="hora" id="hora" class="form-select" required>
              <option value="">Escolha a hora</option>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Nº Pessoas</label>
            <input type="number" name="n_pessoas" class="form-control" value="<?= $n_pessoas ?>" min="1" max="276" required>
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
              <option value="<?= htmlspecialchars($ev) ?>" <?= $evento == $ev ? 'selected' : '' ?>>
                <?= htmlspecialchars(ucfirst($ev)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Observações</label>
          <textarea name="observacoes" class="form-control" rows="3"><?= htmlspecialchars($observacoes) ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Estado</label>
          <select name="estado" class="form-select" required>
            <option value="Pendente" <?= $estado == 'Pendente' ? 'selected' : '' ?>>Pendente</option>
            <option value="Confirmada" <?= $estado == 'Confirmada' ? 'selected' : '' ?>>Confirmada</option>
            <option value="Cancelada" <?= $estado == 'Cancelada' ? 'selected' : '' ?>>Cancelada</option>
          </select>
        </div>
      </div>

      <div class="form-section">
        <div class="form-section-title">
          <i class="bi bi-grid-3x3-gap"></i>Selecionar Mesas
        </div>
        <div class="mesa-grid">
          <?php $count = 0; foreach ($mesas as $mesa): 
            $count++;
          ?>
            <div class="mesa-card">
              <input type="checkbox" name="id_mesa[]" value="<?= $mesa['id_mesa'] ?>" 
                     <?= in_array($mesa['id_mesa'], $id_mesas) ? 'checked' : '' ?>>
              <div class="mesa-num">Mesa <?= $mesa['numero'] ?></div>
              <div class="estado"><?= $mesa['capacidade'] ?> pessoas</div>
            </div>
          <?php endforeach; ?>
          <?php for ($i = $count; $i < 10; $i++): ?>
            <div class="mesa-card" style="visibility:hidden;"></div>
          <?php endfor; ?>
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
      </div>
      
      <small class="text-muted">Pode selecionar mais do que uma mesa.</small>
      <div class="d-flex justify-content-end gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-circle me-1"></i>Salvar
        </button>
        <a href="reservas.php" class="btn btn-secondary">
          <i class="bi bi-x-circle me-1"></i>Cancelar
        </a>
      </div>
    </form>
  </div>

  <script>
    function mudarPagina(novaPagina) {
      const form = document.querySelector('form');
      const formData = new FormData(form);
      formData.append('pagina', novaPagina);
      
      const tempForm = document.createElement('form');
      tempForm.method = 'POST';
      tempForm.action = window.location.pathname + '?id=<?= $id ?>';
      
      for (let [key, value] of formData.entries()) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        tempForm.appendChild(input);
      }
      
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
        isHoje = dataSelecionada === hojeStr;
      }
      if (diaSemana === 6) { // Sábado: 19:30 - 00:00
        let h = 19, m = 30;
        while (h < 24) {
          let hora = (h < 10 ? '0' : '') + h + ':' + (m === 0 ? '00' : '30');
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

    // Marcar mesas selecionadas e configurar hora
    document.addEventListener('DOMContentLoaded', function() {
      const dataInput = document.getElementById('data');
      const horaSelect = document.getElementById('hora');
      const horaAtual = "<?= htmlspecialchars(isset($hora) ? substr($hora,0,5) : (isset($reserva['hora']) ? substr($reserva['hora'],0,5) : '')) ?>";
      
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
            if (horaAtual === hora) opt.selected = true;
            horaSelect.appendChild(opt);
          });
        }
        dataInput.addEventListener('change', atualizarHoras);
        // Preencher ao carregar se já houver valor
        if (dataInput.value) atualizarHoras();
      }
      
      // Desabilitar dias de semana (segunda a sexta) no input date nativo
      if (dataInput) {
        dataInput.addEventListener('input', function(e) {
          var d = new Date(this.value);
          var day = d.getDay();
          // 0 = domingo, 6 = sábado
          if (day >= 1 && day <= 5) {
            alert('Só é possível reservar aos sábados e domingos!');
            this.value = '';
            if (horaSelect) {
              horaSelect.innerHTML = '<option value="">Escolha a hora</option>';
            }
          } else {
            // Verificar eventos especiais quando a data for alterada
            verificarEventosEspeciais(this.value);
          }
        });
        
        dataInput.addEventListener('invalid', function(e) {
          e.preventDefault();
          alert('Por favor, selecione uma data válida (sábado ou domingo).');
        });
      }
      
      // Função para verificar eventos especiais
      function verificarEventosEspeciais(data) {
        if (!data) return;
        
        fetch('api/eventos_especiais.php?data=' + encodeURIComponent(data))
          .then(resp => resp.json())
          .then(data => {
                      if (data.tem_evento_especial) {
            // Bloquear completamente a data se há evento especial
            dataInput.value = '';
            if (horaSelect) {
              horaSelect.innerHTML = '<option value="">Escolha a hora</option>';
            }
          } else if (data.tem_qualquer_reserva) {
            // REMOVER COMPLETAMENTE eventos especiais se há reservas no dia
            const eventoSelect = document.querySelector('select[name="evento"]');
            if (eventoSelect) {
              // Limpar e recriar apenas com casual
              eventoSelect.innerHTML = `
                <option value="casual">Casual</option>
              `;
              
              // Forçar seleção para casual se não estiver selecionado
              if (eventoSelect.value && eventoSelect.value !== 'casual') {
                eventoSelect.value = '';
              }
            }
                      } else {
            // Se não há reservas, restaurar todos os eventos
            const eventoSelect = document.querySelector('select[name="evento"]');
            if (eventoSelect) {
              // Verificar se já tem todas as opções
              const opcoesAtuais = eventoSelect.querySelectorAll('option');
              const temTodosEventos = opcoesAtuais.length >= 6; // Tipo de Evento + 5 opções
              
              if (!temTodosEventos) {
                // Restaurar opções removidas
                eventoSelect.innerHTML = `
                  <option value="">-- Nenhum --</option>
                  <option value="casual">Casual</option>
                  <option value="batizados">Batizados</option>
                  <option value="aniversarios">Aniversários</option>
                  <option value="empresa">Empresa</option>
                  <option value="casamentos">Casamentos</option>
                `;
              }
            }
          }
          })
          .catch(error => {
            console.error('Erro ao verificar eventos especiais:', error);
          });
      }
      
      const mesasSelecionadas = <?= json_encode($id_mesas) ?>;
      mesasSelecionadas.forEach(function(idMesa) {
        const checkbox = document.querySelector(`input[name="id_mesa[]"][value="${idMesa}"]`);
        if (checkbox) {
          checkbox.checked = true;
          checkbox.closest('.mesa-card').classList.add('mesa-selecionada');
        }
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
    });
    
    // Validação de formulário
    document.addEventListener('DOMContentLoaded', function() {
      const forms = document.querySelectorAll('form');
      forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
          const dataInput = document.getElementById('data');
          if (dataInput && dataInput.value) {
            const data = new Date(dataInput.value);
            const diaSemana = data.getDay();
            if (diaSemana >= 1 && diaSemana <= 5) {
              e.preventDefault();
              alert('Só é possível reservar aos sábados e domingos!');
              return false;
            }
          }
        });
      });
    });
    
    // Validação de telefone e NIF
    document.addEventListener('DOMContentLoaded', function() {
      document.getElementById("telefone").addEventListener("input", function () {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length > 9) this.value = this.value.slice(0, 9);
      });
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

    document.getElementById("telefone").addEventListener("input", function () {
      if (this.value.length > 9) {
        this.value = this.value.slice(0, 9);
      }
    });
  </script>
</body>
</html> 