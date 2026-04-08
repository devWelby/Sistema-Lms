<?php
// logout.php
session_start();

// 1. Destrói as variáveis de sessão
$_SESSION = array();

// 2. Apaga o Cookie de "Lembrar Senha" (definindo tempo no passado)
if (isset($_COOKIE['lms_user'])) {
    setcookie('lms_user', '', time() - 3600, '/');
}

// 3. Destrói a sessão completamente
session_destroy();

// 4. Redireciona para o login
header("Location: login.php");
exit;
