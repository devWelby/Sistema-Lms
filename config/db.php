<?php
// config/db.php

$host = getenv('LMS_DB_HOST') ?: 'localhost';
$dbname = getenv('LMS_DB_NAME') ?: 'lms_system';
$username = getenv('LMS_DB_USER') ?: 'root';
$password = getenv('LMS_DB_PASS') ?: '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    // Configura o PDO para lançar exceções em caso de erro (bom para debug)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Configura o retorno padrão como Objeto
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
    // Evita emulação de prepares para melhorar segurança das consultas.
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}

if (!defined('LMS_REMEMBER_SECRET')) {
    // Use a variável de ambiente LMS_REMEMBER_SECRET em produção.
    define('LMS_REMEMBER_SECRET', getenv('LMS_REMEMBER_SECRET') ?: 'change-this-secret-in-production');
}

// Inicia a sessão em todas as páginas que incluírem este arquivo
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
