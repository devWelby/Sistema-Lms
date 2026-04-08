<?php
// quiz_result.php
require 'config/db.php';
require 'includes/protect.php';

if (!isset($_GET['attempt_id'])) {
    header("Location: dashboard.php");
    exit;
}
$attempt_id = (int)$_GET['attempt_id'];

// Busca resultado
$stmt = $pdo->prepare("
    SELECT qa.*, q.min_percentage, m.title as module_title 
    FROM quiz_attempts qa 
    JOIN quizzes q ON qa.quiz_id = q.id 
    JOIN modules m ON q.module_id = m.id
    WHERE qa.id = ? AND qa.user_id = ?
");
$stmt->execute([$attempt_id, $_SESSION['user_id']]);
$result = $stmt->fetch();

if (!$result) die("Resultado não encontrado.");

$quizModuleStmt = $pdo->prepare("SELECT module_id FROM quizzes WHERE id = ?");
$quizModuleStmt->execute([$result->quiz_id]);
$module_id = (int)$quizModuleStmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Resultado da Avaliação</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="container" style="text-align:center; padding-top: 50px;">

        <div class="card" style="max-width: 500px; margin: 0 auto; padding: 40px;">
            <h1 style="margin:0;">Resultado Final</h1>
            <p style="color:var(--text-muted);">Módulo: <?php echo htmlspecialchars($result->module_title); ?></p>

            <div style="font-size: 4rem; font-weight: bold; margin: 20px 0; color: <?php echo $result->passed ? 'var(--success)' : 'var(--danger)'; ?>;">
                <?php echo $result->score; ?>%
            </div>

            <?php if ($result->passed): ?>
                <h2 style="color: var(--success);">🎉 APROVADO!</h2>
                <p>Parabéns, guarda! Você atingiu a nota necessária.</p>
            <?php else: ?>
                <h2 style="color: var(--danger);">🚫 REPROVADO</h2>
                <p>Você precisa de <?php echo $result->min_percentage; ?>% para passar.</p>
                <a href="quiz.php?module_id=<?php echo $module_id; ?>" class="button" style="margin-top:20px;">Tentar Novamente</a>
            <?php endif; ?>

            <hr style="border:0; border-top:1px solid var(--border); margin: 30px 0;">
            <a href="dashboard.php" class="button btn-outline">Voltar ao Painel</a>
        </div>

    </div>
</body>

</html>