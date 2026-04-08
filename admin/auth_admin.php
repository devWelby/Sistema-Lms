<?php
// admin/auth_admin.php

// Só inicia a sessão se ela AINDA NÃO estiver ativa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    // Se não for logado OU não for admin, manda para o dashboard de aluno ou login
    header("Location: ../login.php");
    exit;
}
