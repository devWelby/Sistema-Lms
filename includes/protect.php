<?php
// includes/protect.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    // Detecta se o script atual está dentro da pasta 'admin'
    // Se estiver, volta um nível (../). Se não, fica no mesmo nível.
    $path = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) ? '../login.php' : 'login.php';

    header("Location: $path");
    exit;
}
