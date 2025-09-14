<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
  <meta name="description" content="Sistema de gestão do restaurante Barriga Cheia">
  
  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  
  <!-- Fontes -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Ícones -->
  <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
  
  <!-- CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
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
    .sidebar .nav-link.active, .sidebar .nav-link:hover {
      background: var(--cor-tabela-header);
      color: var(--cor-principal) !important;
      font-weight: 700;
    }
    .sidebar .nav-link {
      color: var(--cor-texto);
      font-weight: 500;
      border-radius: 1.1rem;
      transition: background .15s, color .15s;
      margin-bottom: 2px;
      display: flex;
      align-items: center;
      gap: .7rem;
      padding: .7rem 1.2rem;
    }
    .sidebar .nav-link i {
      font-size: 1.25rem;
      opacity: .85;
    }
    .sidebar .nav-link.text-danger, .sidebar .nav-link.text-danger:hover {
      color: #e94e1b !important;
      font-weight: 700;
      background: #fff5f0;
    }
    .topbar {
      background: #fff;
      border-radius: 1.1rem;
      box-shadow: 0 2px 16px rgba(233,78,27,0.07);
      padding: 1.1rem 2rem 1.1rem 2rem;
      margin-bottom: 2rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .topbar h4 {
      color: var(--cor-principal);
      font-weight: 700;
      letter-spacing: .5px;
    }
    .btn-icon {
      border-radius: 50%;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0;
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <!-- Sidebar -->
    <div class="sidebar">
      <div class="sidebar-header">
        <div class="sidebar-logo">
          <img src="assets/img/logo_barriga.png" alt="<?php echo SITE_NAME; ?>">
          <h3><?php echo SITE_NAME; ?></h3>
        </div>
      </div>
      
      <div class="sidebar-menu">
        <ul class="nav flex-column">
          <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php">
              <i class="ri-dashboard-line"></i>
              <span>Dashboard</span>
            </a>
          </li>
          <?php 
          // Verificar se é funcionário
          $is_funcionario = (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario');
          if (!$is_funcionario): 
          ?>
          <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reservas.php' ? 'active' : ''; ?>" href="reservas.php">
              <i class="ri-calendar-check-line"></i>
              <span>Reservas</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'active' : ''; ?>" href="clientes.php">
              <i class="ri-user-line"></i>
              <span>Clientes</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'mesas.php' ? 'active' : ''; ?>" href="mesas.php">
              <i class="ri-restaurant-line"></i>
              <span>Mesas</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'relatorios.php' ? 'active' : ''; ?>" href="relatorios.php">
              <i class="ri-file-list-line"></i>
              <span>Relatórios</span>
            </a>
          </li>
          <?php endif; ?>
          <?php if (isset($_SESSION['user_email']) && $_SESSION['user_email'] === 'barrigacheia5@gmail.com'): ?>
          <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'gestao-funcionarios.php' ? 'active' : ''; ?>" href="gestao-funcionarios.php">
              <i class="ri-team-line"></i>
              <span>Gestão de Funcionários</span>
            </a>
          </li>
          <?php endif; ?>
          <li class="nav-item mt-3">
            <a class="nav-link text-danger fw-bold" href="logout.php">
              <i class="ri-logout-box-r-line"></i>
              <span>Sair</span>
            </a>
          </li>
        </ul>
      </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
      <!-- Topbar -->
      <div class="topbar">
        <div class="d-flex align-items-center">
          <button class="btn btn-outline-secondary btn-icon me-3 d-lg-none" id="sidebar-toggle">
            <i class="ri-menu-line"></i>
          </button>
          <h4 class="mb-0"><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h4>
        </div>
        <div class="d-flex align-items-center">
          <?php if (isset($_SESSION['user_name']) && isset($_SESSION['user_email'])): ?>
          <!-- Mensagens/Avisos de Reservas Pendentes -->
          <div class="dropdown" style="margin-right:1.1rem;">
            <button class="btn p-0 border-0 bg-transparent position-relative" id="msgDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="outline:none;box-shadow:none;">
              <span style="display:inline-flex;align-items:center;gap:.7rem;">
                <span style="background:var(--cor-tabela-header);border-radius:50%;width:44px;height:44px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px #e94e1b22;">
                  <i class="ri-mail-line" style="font-size:1.6rem;color:var(--cor-principal);"></i>
                </span>
                <?php
                // Contador de reservas pendentes
                $res = $conn->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Pendente'");
                $pendentes = $res ? $res->fetch_row()[0] : 0;
                if ($pendentes > 0): ?>
                  <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.85rem;"> <?= $pendentes ?> </span>
                <?php endif; ?>
              </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="msgDropdown" style="min-width:260px;max-width:340px;">
              <li class="px-3 py-2" style="font-weight:700;color:var(--cor-principal);font-size:1.08rem;">
                <i class="ri-mail-line me-2"></i> Avisos
              </li>
              <li><hr class="dropdown-divider"></li>
              <?php
              $result = $conn->query("SELECT r.id_reserva, c.nome, r.data, r.hora FROM reservas r LEFT JOIN clientes c ON r.id_cliente = c.id_cliente WHERE r.estado = 'Pendente' ORDER BY r.data, r.hora LIMIT 8");
              if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()): ?>
                  <li class="px-3 py-2" style="font-size:.98rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    <i class="ri-alert-line text-warning me-2"></i>
                    <b><?= htmlspecialchars($row['nome']) ?></b> reservou para <?= date('d/m/Y', strtotime($row['data'])) ?> às <?= substr($row['hora'],0,5) ?>
                  </li>
                <?php endwhile;
              else: ?>
                <li class="px-3 py-2 text-muted">Nenhuma reserva pendente.</li>
              <?php endif; ?>
            </ul>
          </div>
          <!-- Avatar do utilizador -->
          <div class="dropdown" style="margin-left:1.2rem;">
            <button class="btn p-0 border-0 bg-transparent" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="outline:none;box-shadow:none;">
              <span style="display:inline-flex;align-items:center;gap:.7rem;">
                <span style="background:var(--cor-tabela-header);border-radius:50%;width:44px;height:44px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px #e94e1b22;">
                  <i class="ri-user-3-line" style="font-size:1.7rem;color:var(--cor-principal);"></i>
                </span>
              </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userDropdown" style="min-width:180px;">
              <li class="px-3 py-2" style="font-weight:700;color:var(--cor-principal);font-size:1.08rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= htmlspecialchars($_SESSION['user_name']) ?>
              </li>
              <li class="px-3 pb-2" style="font-size:.97rem;color:#b85c2b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= htmlspecialchars($_SESSION['user_email']) ?>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="ver-perfil.php"><i class="ri-eye-line me-2"></i>Ver Perfil</a></li>
            </ul>
          </div>
          <?php endif; ?>
        </div>
      </div>