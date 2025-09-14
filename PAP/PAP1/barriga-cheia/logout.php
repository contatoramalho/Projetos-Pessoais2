<?php
// filepath: d:\xampp\htdocs\PAP\barriga-cheia\logout.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Mensagem de logout para mostrar no login
$_SESSION['logout_message'] = 'Sessão encerrada com sucesso.';

// Limpa e destrói a sessão
session_unset();
session_destroy();

// Redireciona para login
header('Location: login_novo.php');
exit();