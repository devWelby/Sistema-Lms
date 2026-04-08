<?php
// dashboard.php
require 'config/db.php';
require 'includes/protect.php';

// Buscar Módulos
$modules = $pdo->query("SELECT * FROM modules ORDER BY id ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal do Aluno - AMUSP</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Animação para chamar atenção para a prova */
        @keyframes pulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.02);
                box-shadow: 0 0 15px rgba(251, 191, 36, 0.5);
            }

            100% {
                transform: scale(1);
            }
        }
    </style>
</head>

<body>

    <header>
        <div class="header-content">
            <a href="dashboard.php" class="logo-area">
                <img src="assets/img/logo.png" class="logo-img" style="border-radius: 4px;">
                <div class="logo-text">
                    AMUSP
                    <span>Portal do Aluno</span>
                </div>
            </a>

            <?php
            // Buscar avatar do usuário logado
            $stmtAvatar = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
            $stmtAvatar->execute([$_SESSION['user_id']]);
            $userAvatar = $stmtAvatar->fetchColumn();
            ?>

            <nav class="nav-links">
                <span style="font-size: 0.9rem; margin-right: 10px; display: none; @media(min-width: 768px){display: inline;} color: var(--text-muted);">
                    Olá, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>

                <a href="library.php" style="font-weight: 600;">📚 Biblioteca</a>

                <a href="perfil.php" style="display: flex; align-items: center; gap: 8px; font-weight: 600;">
                    <?php if ($userAvatar && file_exists("assets/uploads/avatars/" . $userAvatar)): ?>
                        <img src="assets/uploads/avatars/<?php echo $userAvatar; ?>"
                            style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary);">
                    <?php else: ?>
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: #334155; display: flex; align-items: center; justify-content: center; border: 1px solid var(--border); color: #fff; font-size: 14px;">
                            👤
                        </div>
                    <?php endif; ?>
                    Perfil
                </a>

                <a href="logout.php" class="btn-logout">Sair</a>
            </nav>
        </div>
    </header>

    <div class="container">

        <div class="welcome-banner">
            <h1>Bem-vindo, Guarda! 👮</h1>
            <p>Selecione um curso abaixo para iniciar sua capacitação.</p>
        </div>

        <div class="grid-layout">
            <?php foreach ($modules as $mod): ?>

                <?php
                // Lógica de Progresso
                $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE module_id = ?");
                $stmtTotal->execute([$mod->id]);
                $totalLessons = $stmtTotal->fetchColumn();

                $stmtDone = $pdo->prepare("SELECT COUNT(*) FROM progress p JOIN lessons l ON p.lesson_id = l.id WHERE l.module_id = ? AND p.user_id = ? AND p.completed = 1");
                $stmtDone->execute([$mod->id, $_SESSION['user_id']]);
                $completedLessons = $stmtDone->fetchColumn();

                $percent = ($totalLessons > 0) ? round(($completedLessons / $totalLessons) * 100) : 0;

                // Buscar aulas
                $stmt = $pdo->prepare("SELECT l.*, p.completed FROM lessons l LEFT JOIN progress p ON l.id = p.lesson_id AND p.user_id = :uid WHERE l.module_id = :mid ORDER BY l.order_position ASC");
                $stmt->execute([':mid' => $mod->id, ':uid' => $_SESSION['user_id']]);
                $lessons = $stmt->fetchAll();
                ?>

                <div class="card">
                    <h3 style="color:var(--primary);">🛡️ <?php echo htmlspecialchars($mod->title); ?></h3>

                    <div class="progress-wrapper">
                        <div class="progress-info">
                            <span>Progresso</span>
                            <span style="color:var(--primary);"><?php echo $percent; ?>%</span>
                        </div>
                        <div class="progress-bg">
                            <div class="progress-fill" style="width: <?php echo $percent; ?>%;"></div>
                        </div>
                    </div>

                    <div class="lesson-list">
                        <?php if (count($lessons) == 0): ?>
                            <p style="color: var(--text-muted); font-style: italic;">Aguardando conteúdo.</p>
                        <?php else: ?>
                            <?php foreach ($lessons as $l): ?>
                                <div class="lesson-item">
                                    <div style="display:flex; align-items:center; gap: 8px;">
                                        <?php echo $l->completed ? '<span style="color:var(--success)">✅</span>' : '<span style="color:var(--text-muted)">⚪</span>'; ?>
                                        <span style="font-weight: 500; font-size: 0.9rem;"><?php echo htmlspecialchars($l->title); ?></span>
                                    </div>
                                    <a href="aula.php?id=<?php echo $l->id; ?>" class="button btn-sm" style="font-size: 0.75rem; width:auto;">Acessar</a>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top: 20px; border-top: 1px solid var(--border); padding-top: 15px;">
                        <?php if ($percent == 100): ?>
                            <?php
                            // Verifica se existe prova para este módulo
                            $quizQ = $pdo->prepare("SELECT id FROM quizzes WHERE module_id = ?");
                            $quizQ->execute([$mod->id]);
                            $quizExists = $quizQ->fetch();

                            if ($quizExists):
                                // Verifica se o aluno já passou
                                $passQ = $pdo->prepare("SELECT passed FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND passed = 1 LIMIT 1");
                                $passQ->execute([$quizExists->id, $_SESSION['user_id']]);
                                $alreadyPassed = $passQ->fetch();
                            ?>

                                <?php if ($alreadyPassed): ?>
                                    <button class="button" style="background: var(--success); cursor: default; color:white;">
                                        🏆 Módulo Concluído (Aprovado)
                                    </button>
                                <?php else: ?>
                                    <a href="quiz.php?module_id=<?php echo $mod->id; ?>" class="button" style="background: var(--primary); color:#000; animation: pulse 2s infinite;">
                                        📝 Realizar Avaliação Final
                                    </a>
                                <?php endif; ?>

                            <?php else: ?>
                                <p style="text-align:center; color:var(--text-muted); font-size:0.9rem;">
                                    Módulo concluído! (Sem avaliação cadastrada)
                                </p>
                            <?php endif; ?>

                        <?php else: ?>
                            <button class="button" disabled style="opacity: 0.5; cursor: not-allowed; background: var(--border); color: var(--text-muted);">
                                🚫 Avaliação Bloqueada (Conclua as aulas)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php $newsList = $pdo->query("SELECT * FROM news ORDER BY created_at DESC LIMIT 3")->fetchAll(); ?>
        <?php if (count($newsList) > 0): ?>
            <div style="margin-top: 60px; margin-bottom: 20px; border-top: 1px solid var(--border); padding-top: 30px;">
                <h2 style="color: var(--primary); margin-bottom: 20px;">📢 Comunicados Oficiais</h2>
                <div class="grid-layout">
                    <?php foreach ($newsList as $news): ?>
                        <div class="card" style="padding: 0; overflow: hidden; display: flex; flex-direction: column;">
                            <?php if ($news->image_path): ?>
                                <div style="height: 180px; overflow: hidden;">
                                    <img src="assets/uploads/<?php echo $news->image_path; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                            <?php endif; ?>
                            <div style="padding: 20px; flex: 1;">
                                <small style="color: var(--primary); font-weight: bold;"><?php echo date('d/m/Y', strtotime($news->created_at)); ?></small>
                                <h3 style="font-size: 1.1rem; margin: 10px 0; color: white;"><?php echo htmlspecialchars($news->title); ?></h3>
                                <p style="color: var(--text-muted); font-size: 0.9rem;"><?php echo nl2br(htmlspecialchars($news->content)); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</body>

</html>