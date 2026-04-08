<?php
// scripts/reset_student.php
// Uso: php scripts/reset_student.php joao@gmail.com 123456

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script deve ser executado via CLI.\n");
}

require __DIR__ . '/../config/db.php';

$email = $argv[1] ?? 'joao@gmail.com';
$senha = $argv[2] ?? '123456';
$hash = password_hash($senha, PASSWORD_DEFAULT);

try {
    $pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['Aluno de Teste', $email, $hash, 'student']);

    echo "Aluno recriado com sucesso.\n";
    echo "Email: {$email}\n";
    echo "Senha: {$senha}\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Erro: {$e->getMessage()}\n");
    exit(1);
}
