<?php
session_start();

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_USER', 'i233336');
define('DB_PASS', 'i233336');
define('DB_NAME', 'i233336_SistemaReservas');

// Configurações do sistema
define('SITE_NAME', 'Barriga Cheia');
define('SITE_URL', 'http://localhost/PAP1/barriga-cheia');

// Timezone
date_default_timezone_set('Europe/Lisbon');

// Inclui o arquivo de conexão com o banco de dados
require_once 'db.php';
?>