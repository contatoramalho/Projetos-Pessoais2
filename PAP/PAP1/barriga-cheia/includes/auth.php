<?php
// filepath: d:\xampp\htdocs\PAP\barriga-cheia\includes\auth.php

require_once 'config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkAuth() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: login_novo.php');
        exit();
    }
}

// Login fixo: só aceita o email e senha definidos
function login($email, $password) {
    if ($email === 'barrigacheia5@gmail.com' && $password === 'barrigacheia5') {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_nome'] = 'Administrador';
        $_SESSION['user_email'] = $email;
        $_SESSION['user_tipo'] = 'Admin';
        return true;
    }
    return false;
}

// Função para verificar se o utilizador é funcionário
function isFuncionario() {
    return isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'Funcionario';
}

// Função para restringir acesso de funcionário
function checkFuncionarioPermissao($allowed_pages = []) {
    if (isFuncionario()) {
        $current_page = basename($_SERVER['PHP_SELF']);
        if (!in_array($current_page, $allowed_pages)) {
            include __DIR__ . '/permissao_negada.php';
            exit();
        }
    }
}
?>