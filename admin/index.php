<?php
// admin/index.php
require '../config/db.php';
require 'auth_admin.php';

// --- LÓGICA DE EXCLUSÃO ---
$msg_module = '';
if (isset($_GET['delete_module'])) {
    $id = (int)$_GET['delete_module'];
    $pdo->prepare("DELETE FROM modules WHERE id = ?")->execute([$id]);
    $msg_module = "<div class='msg msg-success'>Módulo removido!</div>";
}

if (isset($_GET['delete_lesson'])) {
    $id = (int)$_GET['delete_lesson'];
    $stmt = $pdo->prepare("SELECT video_url, pdf_file FROM lessons WHERE id = ?");
    $stmt->execute([$id]);
    $lesson = $stmt->fetch();

    if ($lesson) {
        if ($lesson->pdf_file && file_exists("../assets/uploads/" . $lesson->pdf_file)) {
            unlink("../assets/uploads/" . $lesson->pdf_file);
        }
        if ($lesson->video_url && strpos($lesson->video_url, 'http') === false && file_exists("../assets/uploads/" . $lesson->video_url)) {
            unlink("../assets/uploads/" . $lesson->video_url);
        }
    }

    $pdo->prepare("DELETE FROM lessons WHERE id = ?")->execute([$id]);
    $msg_module = "<div class='msg msg-success'>Aula removida!</div>";
}

// --- LÓGICA DE CRIAÇÃO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['module_title'])) {
    $title = trim($_POST['module_title']);
    $check = $pdo->prepare("SELECT id FROM modules WHERE title = ?");
    $check->execute([$title]);

    if ($check->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO modules (title) VALUES (:title)");
        $stmt->execute([':title' => $title]);
        header("Refresh:0");
        exit;
    } else {
        $msg_module = "<div class='msg msg-error'>Já existe um módulo com esse nome.</div>";
    }
}

// STATS
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalLessons = $pdo->query("SELECT COUNT(*) FROM lessons")->fetchColumn();
$totalViews = $pdo->query("SELECT COUNT(*) FROM progress WHERE completed = 1")->fetchColumn();

$modules = $pdo->query("SELECT * FROM modules ORDER BY id ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin - AMUSP</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>

    <div class="container">

        <div class="grid-layout" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 30px;">
            <div class="card" style="text-align:center; border-left: 4px solid var(--primary);">
                <div style="font-size: 2rem; font-weight: bold; color: white;"><?php echo $totalStudents; ?></div>
                <div style="color: var(--text-muted);">Alunos Ativos</div>
            </div>
            <div class="card" style="text-align:center; border-left: 4px solid var(--success);">
                <div style="font-size: 2rem; font-weight: bold; color: white;"><?php echo $totalLessons; ?></div>
                <div style="color: var(--text-muted);">Aulas Disponíveis</div>
            </div>
            <div class="card" style="text-align:center; border-left: 4px solid #3b82f6;">
                <div style="font-size: 2rem; font-weight: bold; color: white;"><?php echo $totalViews; ?></div>
                <div style="color: var(--text-muted);">Aulas Concluídas</div>
            </div>
        </div>

        <div class="top-actions" style="margin-bottom: 20px; text-align: right;">
            <a href="users.php" class="button btn-sm" style="background-color: var(--success); color: #1a2236; width: auto;">👥 Gerenciar Alunos</a>
        </div>

        <div class="card" style="margin-bottom: 30px;">
            <h2>Gestão de Conteúdo</h2>
            <?php if ($msg_module) echo $msg_module; ?>

            <form method="POST" style="margin-top: 20px;">
                <h3>Criar Novo Módulo</h3>
                <div class="flex-gap create-module-form" style="align-items: stretch;">
                    <input type="text" name="module_title" placeholder="Nome do Módulo (ex: Armamento e Tiro)" required style="flex: 1; margin:0;">
                    <button type="submit" style="width: auto; margin:0;">CRIAR</button>
                </div>
            </form>
        </div>

        <div class="grid-layout" style="grid-template-columns: 1fr;">
            <?php foreach ($modules as $mod): ?>
                <div class="card">
                    <div class="flex-between module-header">
                        <h3 style="margin:0; color: var(--primary);">📂 <?php echo htmlspecialchars($mod->title); ?></h3>

                        <div class="flex-gap">
                            <?php
                            $quizCheck = $pdo->prepare("SELECT id FROM quizzes WHERE module_id = ?");
                            $quizCheck->execute([$mod->id]);
                            $quizExists = $quizCheck->fetch();
                            ?>

                            <?php if ($quizExists): ?>
                                <a href="quiz_analytics.php?quiz_id=<?php echo $quizExists->id; ?>"
                                    class="button btn-sm" style="background: #3b82f6; color: white;" title="Ver Gráficos">
                                    📊 Relatórios
                                </a>
                            <?php endif; ?>

                            <a href="manage_quiz.php?module_id=<?php echo $mod->id; ?>"
                                class="button btn-sm" style="background: #eab308; color: #1a2236;" title="Prova Final">
                                📝 Prova
                            </a>

                            <a href="edit_module.php?id=<?php echo $mod->id; ?>" class="button btn-sm btn-outline" title="Editar">✏️</a>

                            <a href="?delete_module=<?php echo $mod->id; ?>" onclick="return confirm('ATENÇÃO: Apagar este módulo?');"
                                class="button btn-sm" style="background: transparent; border: 1px solid var(--danger); color: var(--danger);" title="Excluir">
                                🗑️
                            </a>
                        </div>
                    </div>

                    <?php
                    $lessons = $pdo->prepare("SELECT * FROM lessons WHERE module_id = :mid ORDER BY order_position ASC");
                    $lessons->execute([':mid' => $mod->id]);
                    $lessonData = $lessons->fetchAll();
                    ?>

                    <?php if (count($lessonData) == 0): ?>
                        <p style="color: var(--text-muted); font-style: italic;">(Nenhuma aula cadastrada)</p>
                    <?php else: ?>
                        <?php foreach ($lessonData as $l): ?>
                            <div class="lesson-item">
                                <div>🎥 <?php echo htmlspecialchars($l->title); ?></div>
                                <div class="flex-gap">
                                    <a href="edit_lesson.php?id=<?php echo $l->id; ?>" class="button btn-sm btn-outline">✏️ Editar</a>
                                    <a href="?delete_lesson=<?php echo $l->id; ?>" onclick="return confirm('Apagar aula?');" class="button btn-sm" style="background:transparent; border:1px solid var(--danger); color:var(--danger);">✕</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <a href="upload.php?module_id=<?php echo $mod->id; ?>" class="button btn-outline" style="width: 100%; margin-top: 15px;">+ Adicionar Aula</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>

</html>