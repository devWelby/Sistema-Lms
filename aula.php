<?php
// aula.php
require 'config/db.php';
require 'includes/protect.php';

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$lesson_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Buscar dados
$stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = :id");
$stmt->execute([':id' => $lesson_id]);
$lesson = $stmt->fetch();

if (!$lesson) die("Aula não encontrada.");

// Verificar Progresso
$prog = $pdo->prepare("SELECT completed FROM progress WHERE user_id = :uid AND lesson_id = :lid");
$prog->execute([':uid' => $user_id, ':lid' => $lesson_id]);
$status = $prog->fetch();
$ja_completou = ($status && $status->completed);

// Marcar Concluída
if (isset($_POST['mark_completed'])) {
    if (!$ja_completou) {
        $ins = $pdo->prepare("INSERT INTO progress (user_id, lesson_id, completed) VALUES (:uid, :lid, 1)");
        $ins->execute([':uid' => $user_id, ':lid' => $lesson_id]);
    }
    header("Refresh:0");
    exit;
}

// Verifica se TEM vídeo e qual tipo
$tem_video = !empty($lesson->video_url);
$is_youtube = (strpos($lesson->video_url ?? '', 'http') !== false);

// Se não tem vídeo, o botão já começa liberado
$botao_liberado = (!$tem_video || $ja_completou);
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($lesson->title); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://www.youtube.com/iframe_api"></script>
    <style>
        button:disabled {
            background-color: var(--border) !important;
            cursor: not-allowed;
            opacity: 0.7;
        }

        .pdf-viewer {
            width: 100%;
            height: 600px;
            border: none;
            border-radius: 8px;
            margin-top: 20px;
            background: #eee;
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
                    <span>Sala de Aula</span>
                </div>
            </a>
    </header>

    <div class="container">

        <?php if ($tem_video): ?>
            <div class="video-wrapper">
                <?php if ($is_youtube): ?>
                    <?php
                    // Extrair ID do YouTube de forma segura
                    $vid_id = '';
                    if (preg_match('/(embed\/|v=|youtu\.be\/)([^&?\/]+)/', $lesson->video_url, $matches)) {
                        $vid_id = $matches[2];
                    } else {
                        // Fallback simples
                        $parts = explode('/', $lesson->video_url);
                        $vid_id = end($parts);
                    }
                    ?>
                    <div id="player"></div>
                    <script>
                        var player;

                        function onYouTubeIframeAPIReady() {
                            player = new YT.Player('player', {
                                height: '100%',
                                width: '100%',
                                videoId: '<?php echo $vid_id; ?>',
                                events: {
                                    'onStateChange': onPlayerStateChange
                                }
                            });
                        }

                        function onPlayerStateChange(event) {
                            if (event.data == 0) liberarBotao(); // 0 = Terminou
                        }
                    </script>
                <?php else: ?>
                    <video id="myVideo" width="100%" height="100%" controls controlsList="nodownload">
                        <source src="assets/uploads/<?php echo $lesson->video_url; ?>" type="video/mp4">
                    </video>
                    <script>
                        document.getElementById('myVideo').onended = function() {
                            liberarBotao();
                        };
                    </script>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px;">
                <h2 style="margin:0; font-size:1.5rem;">
                    <?php echo $tem_video ? '🎥' : '📄'; ?>
                    <?php echo htmlspecialchars($lesson->title); ?>
                </h2>

                <form method="POST">
                    <?php if ($ja_completou): ?>
                        <button type="button" style="background: var(--success); cursor: default;">✅ Concluída</button>
                    <?php else: ?>
                        <button type="submit" name="mark_completed" id="btn-concluir"
                            <?php echo $botao_liberado ? '' : 'disabled'; ?>>
                            <?php echo $botao_liberado ? 'Marcar como Concluída' : '🔒 Assista para liberar'; ?>
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <?php if ($lesson->pdf_file): ?>
                <hr style="border:0; border-top:1px solid var(--border); margin:20px 0;">

                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0;">Material de Leitura</h3>
                    <a href="assets/uploads/<?php echo $lesson->pdf_file; ?>" download class="button btn-outline btn-sm">⬇ Baixar Arquivo</a>
                </div>

                <iframe src="assets/uploads/<?php echo $lesson->pdf_file; ?>" class="pdf-viewer"></iframe>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function liberarBotao() {
            const btn = document.getElementById('btn-concluir');
            if (btn) {
                btn.disabled = false;
                btn.innerText = "Marcar como Concluída";
                btn.style.backgroundColor = "var(--primary)";
            }
        }
    </script>
</body>

</html>