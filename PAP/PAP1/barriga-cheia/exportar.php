<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

// Remove exportação para Excel e PDF, deixa só o redirecionamento
header("Location: relatorios.php");
exit;