<?php
// Página de permissão negada para funcionários
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Permissão Negada</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #fff5f0; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
    .erro-permissao {
      background: #fff;
      border-radius: 1.2rem;
      box-shadow: 0 2px 16px #e94e1b22;
      padding: 3rem 2.5rem;
      text-align: center;
      max-width: 420px;
      margin: auto;
    }
    .erro-permissao h1 { color: #e94e1b; font-size: 2.2rem; font-weight: 800; margin-bottom: 1.2rem; }
    .erro-permissao p { color: #333; font-size: 1.15rem; margin-bottom: 1.5rem; }
    .erro-permissao i { font-size: 3.5rem; color: #e94e1b; margin-bottom: 1.2rem; }
  </style>
</head>
<body>
  <div class="erro-permissao">
    <i class="bi bi-shield-lock-fill"></i>
    <h1>Permissão Negada</h1>
    <p>Não tem permissão para aceder a esta página.<br>Contacte o administrador se precisar de acesso.</p>
    <a href="index.php" class="btn btn-primary mt-2">Voltar ao início</a>
  </div>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</body>
</html> 