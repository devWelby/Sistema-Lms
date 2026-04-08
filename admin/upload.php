<?php
// admin/upload.php
require '../config/db.php';
require 'auth_admin.php';

$msg = '';
$mod_id_url = isset($_GET['module_id']) ? (int)$_GET['module_id'] : 0;

if ($mod_id_url <= 0) {
    header('Location: index.php');
    exit;
}

// Busca o nome do módulo
$modQuery = $pdo->prepare("SELECT title FROM modules WHERE id = ?");
$modQuery->execute([$mod_id_url]);
$currentModule = $modQuery->fetch();
$moduleName = $currentModule ? $currentModule->title : 'Desconhecido';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $module_id = (int)($_POST['module_id'] ?? 0);
    $title = trim($_POST['title']);
    $video_type = $_POST['video_type'] ?? 'none';

    if ($module_id <= 0) {
        $msg = 'Módulo inválido.';
    }

    // Garante que a pasta existe
    if (!is_dir('../assets/uploads')) {
        mkdir('../assets/uploads', 0777, true);
    }

    // 1. VERIFICAÇÃO DE DUPLICIDADE
    $check = $pdo->prepare("SELECT id FROM lessons WHERE title = :title AND module_id = :mid");
    $check->execute([':title' => $title, ':mid' => $module_id]);

    if ($check->rowCount() > 0) {
        $msg = "Erro: Já existe uma aula chamada <strong>'$title'</strong> neste módulo!";
    } else {

        // --- PROCESSAMENTO DO VÍDEO (AGORA OPCIONAL) ---
        $video_url = '';
        $erro_upload = false;

        if ($video_type === 'youtube') {
            $video_link = trim((string)($_POST['video_link'] ?? ''));
            if (!filter_var($video_link, FILTER_VALIDATE_URL)) {
                $msg = 'Link de vídeo inválido.';
                $erro_upload = true;
            } else {
                $video_url = $video_link;
            }
        } elseif ($video_type === 'upload') {
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === 0) {
                $ext = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
                $ext = strtolower($ext);
                if (!in_array($ext, ['mp4', 'webm'], true)) {
                    $msg = 'Formato de vídeo inválido. Use MP4 ou WEBM.';
                    $erro_upload = true;
                } else {
                    $new_name = 'vid_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    $dest = '../assets/uploads/' . $new_name;
                    if (move_uploaded_file($_FILES['video_file']['tmp_name'], $dest)) {
                        $video_url = $new_name;
                    } else {
                        $msg = "Falha ao mover arquivo de vídeo.";
                        $erro_upload = true;
                    }
                }
            }
        }

        // --- PROCESSAMENTO DO PDF ---
        $pdf_path = null;
        // Verifica se enviou PDF
        $enviou_pdf = (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === 0);

        if ($enviou_pdf) {
            $ext = pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION);
            $ext = strtolower($ext);
            if ($ext !== 'pdf') {
                $msg = 'Formato inválido para material. Use apenas PDF.';
                $erro_upload = true;
            } else {
                $new_name = 'pdf_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $dest = '../assets/uploads/' . $new_name;
                if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $dest)) {
                    $pdf_path = $new_name;
                } else {
                    $msg = "Erro ao fazer upload do PDF.";
                    $erro_upload = true;
                }
            }
        }

        // --- VALIDAÇÃO FINAL: PRECISA DE VÍDEO *OU* PDF ---
        // Se não tem vídeo E não tem PDF, aí sim é erro.
        if (empty($video_url) && !$pdf_path && !$msg) {
            $msg = "Erro: Você precisa enviar pelo menos um Vídeo <strong>OU</strong> um PDF.";
            $erro_upload = true;
        }

        // Se não houve erro, salva
        if (!$erro_upload && ($video_url || $pdf_path)) {
            $stmt = $pdo->prepare("INSERT INTO lessons (module_id, title, video_url, pdf_file) VALUES (:mid, :title, :vid, :pdf)");

            if ($stmt->execute([':mid' => $module_id, ':title' => $title, ':vid' => $video_url, ':pdf' => $pdf_path])) {
                header("Location: index.php");
                exit;
            } else {
                $msg = "Erro ao salvar no banco de dados.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <title>Nova Aula</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        function toggleVideoInput() {
            const type = document.getElementById('video_type').value;
            const divYoutube = document.getElementById('input_youtube');
            const divUpload = document.getElementById('input_upload');

            if (type === 'none') {
                divYoutube.style.display = 'none';
                divUpload.style.display = 'none';
            } else if (type === 'youtube') {
                divYoutube.style.display = 'block';
                divUpload.style.display = 'none';
            } else {
                divYoutube.style.display = 'none';
                divUpload.style.display = 'block';
            }
        }
    </script>
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>
    <div class="container">
        <div class="card" style="max-width: 600px; margin: 0 auto;">

            <a href="index.php" style="font-size: 0.9rem; color: var(--text-muted);">&larr; Voltar</a>
            <h2 style="margin-top: 10px;">Nova Aula em: <span style="color: var(--primary);"><?php echo htmlspecialchars($moduleName); ?></span></h2>

            <?php if ($msg): ?>
                <div class="msg msg-error"><?php echo $msg; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="module_id" value="<?php echo $mod_id_url; ?>">

                <label>Título da Aula / Documento</label>
                <input type="text" name="title" required placeholder="Ex: Apostila de Introdução">

                <label>Conteúdo de Vídeo (Opcional)</label>
                <select name="video_type" id="video_type" onchange="toggleVideoInput()" style="margin-bottom:15px;">
                    <option value="youtube">Link do YouTube</option>
                    <option value="upload">Upload de Arquivo (MP4)</option>
                    <option value="none">❌ Sem Vídeo (Apenas PDF)</option>
                </select>

                <div id="input_youtube">
                    <input type="text" name="video_link" placeholder="Link do YouTube">
                </div>

                <div id="input_upload" style="display:none;">
                    <input type="file" name="video_file" accept="video/mp4,video/webm">
                    <small style="color:var(--text-muted)">Opcional se enviar PDF.</small>
                </div>

                <label style="margin-top:15px; display:block;">Arquivo PDF (Leitura/Download)</label>
                <input type="file" name="pdf_file" accept=".pdf">
                <small style="color:var(--text-muted)">Obrigatório se não houver vídeo.</small>

                <button type="submit" style="margin-top:20px; width: 100%;">Salvar Conteúdo</button>
            </form>
        </div>
    </div>
</body>

</html>