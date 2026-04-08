<?php
// admin/edit_lesson.php
require '../config/db.php';
require 'auth_admin.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = (int)$_GET['id'];
$msg = '';

$stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
$stmt->execute([$id]);
$lesson = $stmt->fetch();
if (!$lesson) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $video_type = $_POST['video_type'];

    // Lógica de VÍDEO
    $new_video_url = $lesson->video_url; // Mantém o antigo por padrão

    if ($video_type === 'youtube') {
        if (!empty($_POST['video_link'])) $new_video_url = $_POST['video_link'];
    } elseif ($video_type === 'upload') {
        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === 0) {
            // Apaga vídeo antigo se for arquivo local
            if (strpos($lesson->video_url, 'http') === false && file_exists("../assets/uploads/" . $lesson->video_url)) {
                unlink("../assets/uploads/" . $lesson->video_url);
            }
            // Upload novo
            $ext = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
            $new_name = 'vid_' . md5(time()) . '.' . $ext;
            move_uploaded_file($_FILES['video_file']['tmp_name'], '../assets/uploads/' . $new_name);
            $new_video_url = $new_name;
        }
    }

    // Lógica de PDF
    $new_pdf = $lesson->pdf_file;
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === 0) {
        if ($lesson->pdf_file && file_exists("../assets/uploads/" . $lesson->pdf_file)) {
            unlink("../assets/uploads/" . $lesson->pdf_file);
        }
        $ext = pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION);
        $new_name = 'pdf_' . md5(time()) . '.' . $ext;
        move_uploaded_file($_FILES['pdf_file']['tmp_name'], '../assets/uploads/' . $new_name);
        $new_pdf = $new_name;
    }

    $sql = "UPDATE lessons SET title = ?, video_url = ?, pdf_file = ? WHERE id = ?";
    $pdo->prepare($sql)->execute([$title, $new_video_url, $new_pdf, $id]);

    $msg = "<div class='msg msg-success'>Aula atualizada!</div>";
    // Atualiza variavel para mostrar na tela
    $lesson->title = $title;
    $lesson->video_url = $new_video_url;
    $lesson->pdf_file = $new_pdf;
}

$is_youtube = (strpos($lesson->video_url, 'http') !== false);
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Editar Aula</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        function toggleVideoInput() {
            const type = document.getElementById('video_type').value;
            document.getElementById('input_youtube').style.display = (type === 'youtube') ? 'block' : 'none';
            document.getElementById('input_upload').style.display = (type === 'upload') ? 'block' : 'none';
        }
    </script>
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>
    <div class="container">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <a href="index.php" style="color:var(--text-muted);">&larr; Voltar</a>
            <h2>Editar: <?php echo htmlspecialchars($lesson->title); ?></h2>
            <?php if ($msg) echo $msg; ?>

            <form method="POST" enctype="multipart/form-data">
                <label>Título</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($lesson->title); ?>" required>

                <label>Trocar Vídeo?</label>
                <select name="video_type" id="video_type" onchange="toggleVideoInput()">
                    <option value="keep">Manter Vídeo Atual</option>
                    <option value="youtube">Trocar por YouTube</option>
                    <option value="upload">Trocar por Arquivo (Upload)</option>
                </select>

                <div id="input_youtube" style="display:none;">
                    <input type="text" name="video_link" placeholder="Novo Link YouTube">
                </div>
                <div id="input_upload" style="display:none;">
                    <input type="file" name="video_file" accept="video/mp4">
                </div>

                <label>Trocar PDF? (Opcional)</label>
                <input type="file" name="pdf_file" accept=".pdf">
                <?php if ($lesson->pdf_file) echo "<small style='color:var(--primary)'>Atualmente: $lesson->pdf_file</small>"; ?>

                <button type="submit" style="margin-top:20px;">Salvar Alterações</button>
            </form>
        </div>
    </div>
</body>

</html>