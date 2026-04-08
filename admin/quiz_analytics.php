<?php
// admin/quiz_analytics.php
require '../config/db.php';
require 'auth_admin.php';

if (!isset($_GET['quiz_id'])) {
    header("Location: index.php");
    exit;
}
$quiz_id = (int)$_GET['quiz_id'];

// 1. Busca Informações do Quiz e Módulo
$quizStmt = $pdo->prepare("SELECT q.*, m.title as module_title FROM quizzes q JOIN modules m ON q.module_id = m.id WHERE q.id = ?");
$quizStmt->execute([$quiz_id]);
$quiz = $quizStmt->fetch();
if (!$quiz) die("Quiz não encontrado.");

// 2. Estatísticas Gerais
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_attempts,
        AVG(score) as avg_score,
        SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as approved_count
    FROM quiz_attempts WHERE quiz_id = ?
");
$statsStmt->execute([$quiz_id]);
$stats = $statsStmt->fetch();

$pass_rate = ($stats->total_attempts > 0) ? round(($stats->approved_count / $stats->total_attempts) * 100) : 0;

// 3. Análise por Questão (Para o Gráfico)
// Calcula % de acerto para cada pergunta
$questionsStatsStmt = $pdo->prepare("
    SELECT 
        qq.id, 
        qq.question_text,
        COUNT(qa.id) as total_answers,
        SUM(CASE WHEN qa.is_correct = 1 THEN 1 ELSE 0 END) as correct_answers
    FROM quiz_questions qq
    LEFT JOIN quiz_answers qa ON qq.id = qa.question_id
    WHERE qq.quiz_id = ?
    GROUP BY qq.id
");
$questionsStatsStmt->execute([$quiz_id]);
$questionsStats = $questionsStatsStmt->fetchAll();

// Prepara dados para o Chart.js
$labels = [];
$data = [];
foreach ($questionsStats as $q) {
    // Limita texto da pergunta para não quebrar o gráfico
    $labels[] = mb_strimwidth($q->question_text, 0, 30, "...");
    $percent = ($q->total_answers > 0) ? round(($q->correct_answers / $q->total_answers) * 100) : 0;
    $data[] = $percent;
}

// 4. Lista de Alunos e Notas
$studentsStmt = $pdo->prepare("
    SELECT u.name, u.email, qa.score, qa.passed, qa.attempted_at, qa.id as attempt_id
    FROM quiz_attempts qa
    JOIN users u ON qa.user_id = u.id
    WHERE qa.quiz_id = ?
    ORDER BY qa.attempted_at DESC
");
$studentsStmt->execute([$quiz_id]);
$students = $studentsStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Analytics da Prova</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>

    <div class="container">
        <a href="index.php" style="color:var(--text-muted);">&larr; Voltar</a>

        <h2 style="color:var(--primary); margin-top:10px;">
            📊 Relatório de Desempenho: <span style="color:white;"><?php echo htmlspecialchars($quiz->module_title); ?></span>
        </h2>

        <div class="grid-layout" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom:30px;">
            <div class="card" style="text-align:center; border-left: 4px solid #3b82f6;">
                <div style="font-size:2rem; font-weight:bold; color:white;"><?php echo $stats->total_attempts; ?></div>
                <div style="color:var(--text-muted);">Tentativas Realizadas</div>
            </div>
            <div class="card" style="text-align:center; border-left: 4px solid var(--primary);">
                <div style="font-size:2rem; font-weight:bold; color:white;"><?php echo round($stats->avg_score); ?>%</div>
                <div style="color:var(--text-muted);">Média da Turma</div>
            </div>
            <div class="card" style="text-align:center; border-left: 4px solid <?php echo $pass_rate >= 70 ? 'var(--success)' : 'var(--danger)'; ?>;">
                <div style="font-size:2rem; font-weight:bold; color:white;"><?php echo $pass_rate; ?>%</div>
                <div style="color:var(--text-muted);">Taxa de Aprovação</div>
            </div>
        </div>

        <div class="card" style="margin-bottom:30px;">
            <h3>📈 Desempenho por Questão (% de Acerto)</h3>
            <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:15px;">
                Identifique quais perguntas estão mais difíceis para os alunos.
            </p>
            <div style="height: 300px;">
                <canvas id="questionsChart"></canvas>
            </div>
        </div>

        <div class="card">
            <h3>📋 Resultados Individuais</h3>
            <div class="table-responsive">
                <table width="100%">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Aluno</th>
                            <th>Nota</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($s->attempted_at)); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($s->name); ?></strong><br>
                                    <small style="color:var(--text-muted);"><?php echo $s->email; ?></small>
                                </td>
                                <td style="font-weight:bold; font-size:1.1rem;">
                                    <?php echo $s->score; ?>%
                                </td>
                                <td>
                                    <?php if ($s->passed): ?>
                                        <span style="color:var(--success); background:rgba(34,197,94,0.1); padding:4px 8px; border-radius:4px;">Aprovado</span>
                                    <?php else: ?>
                                        <span style="color:var(--danger); background:rgba(239,68,68,0.1); padding:4px 8px; border-radius:4px;">Reprovado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="button btn-sm btn-outline" onclick="alert('Funcionalidade de ver prova individual em breve!')">🔍 Detalhes</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('questionsChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: '% de Acerto',
                    data: <?php echo json_encode($data); ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.6)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>

</html>