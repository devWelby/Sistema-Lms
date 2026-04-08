<?php
// scripts/reset_admin.php
// Uso: php scripts/reset_admin.php admin@lms.com 123456

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script deve ser executado via CLI.\n");
}

require __DIR__ . '/../config/db.php';

$email = $argv[1] ?? 'admin@lms.com';
$senha = $argv[2] ?? '123456';
$hash = password_hash($senha, PASSWORD_DEFAULT);

try {
    $pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['Administrador', $email, $hash, 'admin']);

    echo "Admin recriado com sucesso.\n";
    echo "Email: {$email}\n";
    echo "Senha: {$senha}\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Erro: {$e->getMessage()}\n");
    exit(1);
}
