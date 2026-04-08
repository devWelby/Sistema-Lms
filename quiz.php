<?php
// quiz.php
require 'config/db.php';
require 'includes/protect.php';

if (!isset($_GET['module_id'])) {
    header("Location: dashboard.php");
    exit;
}
$module_id = (int)$_GET['module_id'];
$user_id = $_SESSION['user_id'];

// 1. Verificar Progresso (Segurança)
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE module_id = ?");
$stmtTotal->execute([$module_id]);
$totalLessons = $stmtTotal->fetchColumn();

$stmtDone = $pdo->prepare("SELECT COUNT(*) FROM progress p JOIN lessons l ON p.lesson_id = l.id WHERE l.module_id = ? AND p.user_id = ? AND p.completed = 1");
$stmtDone->execute([$module_id, $user_id]);
$completedLessons = $stmtDone->fetchColumn();

// Se não completou tudo, chuta pro dashboard
if ($completedLessons < $totalLessons && $totalLessons > 0) {
    die("<h2 style='color:white; text-align:center; margin-top:50px;'>🚫 Você precisa concluir 100% das aulas antes de fazer a prova! <br><a href='dashboard.php' style='color:yellow'>Voltar</a></h2>");
}

// 2. Buscar Quiz e Questões
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE module_id = ?");
$stmt->execute([$module_id]);
$quiz = $stmt->fetch();

if (!$quiz) die("Nenhuma prova cadastrada para este módulo.");

$questionsStmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
$questionsStmt->execute([$quiz->id]);
$questions = $questionsStmt->fetchAll();

// 3. PROCESSAR RESPOSTAS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acertos = 0;
    $total_questoes = count($questions);
    $respostas_para_salvar = []; // Array temporário

    foreach ($questions as $q) {
        $resposta_aluno_id = $_POST['q_' . $q->id] ?? null;

        if ($resposta_aluno_id) {
            // Busca se é a correta
            $stmtOpt = $pdo->prepare("SELECT is_correct FROM quiz_options WHERE id = ?");
            $stmtOpt->execute([$resposta_aluno_id]);
            $is_correct = $stmtOpt->fetchColumn();

            if ($is_correct) $acertos++;

            // Guarda para salvar no banco depois de criar a tentativa
            $respostas_para_salvar[] = [
                'qid' => $q->id,
                'oid' => $resposta_aluno_id,
                'correct' => $is_correct ? 1 : 0
            ];
        }
    }

    $nota_final = ($total_questoes > 0) ? round(($acertos / $total_questoes) * 100) : 0;
    $passou = ($nota_final >= $quiz->min_percentage) ? 1 : 0;

    // 1. Salva a Tentativa Geral
    $pdo->prepare("INSERT INTO quiz_attempts (user_id, quiz_id, score, passed) VALUES (?, ?, ?, ?)")
        ->execute([$user_id, $quiz->id, $nota_final, $passou]);
    $attempt_id = $pdo->lastInsertId();

    // 2. Salva as Respostas Detalhadas (NOVO!)
    $stmtAnswer = $pdo->prepare("INSERT INTO quiz_answers (attempt_id, question_id, option_id, is_correct) VALUES (?, ?, ?, ?)");
    foreach ($respostas_para_salvar as $resp) {
        $stmtAnswer->execute([$attempt_id, $resp['qid'], $resp['oid'], $resp['correct']]);
    }

    header("Location: quiz_result.php?attempt_id=" . $attempt_id);
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Avaliação Final</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <header>
        <div class="header-content">
            <div class="logo-area">
                <img src="assets/img/logo.png" class="logo-img">
                <div class="logo-text">AMUSP<span>Avaliação</span></div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="card" style="max-width: 800px; margin: 20px auto; border-top: 5px solid var(--primary);">
            <h2 style="text-align:center; color: var(--primary);">📝 Prova Final</h2>
            <p style="text-align:center; color: var(--text-muted);">
                Responda com atenção. Nota mínima: <strong><?php echo $quiz->min_percentage; ?>%</strong>
            </p>

            <form method="POST">
                <?php foreach ($questions as $index => $q): ?>
                    <div style="background: rgba(0,0,0,0.2); padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid var(--border);">
                        <h4 style="margin-top:0; color:white;">
                            <?php echo ($index + 1) . '. ' . htmlspecialchars($q->question_text); ?>
                        </h4>

                        <?php if ($q->image_path): ?>
                            <img src="assets/uploads/quiz/<?php echo $q->image_path; ?>" style="max-width: 100%; max-height: 300px; border-radius: 5px; margin-bottom: 15px;">
                        <?php endif; ?>

                        <?php
                        $opts = $pdo->prepare("SELECT * FROM quiz_options WHERE question_id = ? ORDER BY id ASC");
                        $opts->execute([$q->id]);
                        foreach ($opts->fetchAll() as $opt):
                        ?>
                            <label style="display:flex; gap:10px; align-items:center; cursor:pointer; background: rgba(255,255,255,0.05); padding: 10px; border-radius: 4px; margin-bottom: 5px;">
                                <input type="radio" name="q_<?php echo $q->id; ?>" value="<?php echo $opt->id; ?>" required style="width:20px; margin:0;">
                                <span style="color:white; font-weight:400;"><?php echo htmlspecialchars($opt->option_text); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>

                <button type="submit" style="font-size: 1.2rem; padding: 15px;">FINALIZAR PROVA</button>
            </form>
        </div>
    </div>
</body>

</html>