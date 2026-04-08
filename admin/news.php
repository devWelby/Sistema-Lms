<?php
// admin/news.php
require '../config/db.php';
require 'auth_admin.php';

$msg = '';

// 1. EXCLUIR NOTÍCIA
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT image_path FROM news WHERE id = ?");
    $stmt->execute([$id]);
    $news = $stmt->fetch();

    if ($news && $news->image_path && file_exists("../assets/uploads/" . $news->image_path)) {
        unlink("../assets/uploads/" . $news->image_path);
    }

    $pdo->prepare("DELETE FROM news WHERE id = ?")->execute([$id]);
    $msg = "<div class='msg msg-success'>Notícia removida!</div>";
}

// 2. PUBLICAR NOTÍCIA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $image_path = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        if (!is_dir('../assets/uploads')) mkdir('../assets/uploads', 0777, true);
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $new_name = 'news_' . md5(time()) . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], '../assets/uploads/' . $new_name)) {
                $image_path = $new_name;
            }
        } else {
            $msg = "<div class='msg msg-error'>Formato inválido!</div>";
        }
    }

    if (!$msg) {
        $stmt = $pdo->prepare("INSERT INTO news (title, content, image_path) VALUES (?, ?, ?)");
        if ($stmt->execute([$title, $content, $image_path])) {
            $msg = "<div class='msg msg-success'>Notícia publicada!</div>";
        } else {
            $msg = "<div class='msg msg-error'>Erro ao salvar.</div>";
        }
    }
}

$allNews = $pdo->query("SELECT * FROM news ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Gerenciar Notícias</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .news-item {
            display: flex;
            gap: 15px;
            border-bottom: 1px solid var(--border);
            padding: 15px 0;
            align-items: flex-start;
        }

        .news-thumb {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            background: #333;
            flex-shrink: 0;
        }

        textarea {
            height: 100px;
            resize: vertical;
        }

        /* Ajuste Mobile para lista de notícias */
        @media (max-width: 768px) {
            .news-item {
                flex-direction: column;
            }

            .news-thumb {
                width: 100%;
                height: 150px;
            }
        }
    </style>
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>

    <div class="container">
        <div class="flex-between" style="margin-bottom: 20px;">
            <h2>📢 Quadro de Avisos</h2>
            <a href="index.php" class="button btn-sm" style="background: var(--secondary);">Voltar</a>
        </div>

        <?php if ($msg) echo $msg; ?>

        <div class="grid-layout">

            <div class="card">
                <h3>Criar Nova Publicação</h3>
                <form method="POST" enctype="multipart/form-data">
                    <label>Título do Aviso</label>
                    <input type="text" name="title" placeholder="Ex: Data das Provas Finais" required>

                    <label>Mensagem</label>
                    <textarea name="content" placeholder="Escreva os detalhes aqui..." required></textarea>

                    <label>Imagem (Opcional)</label>
                    <input type="file" name="image" accept="image/*">

                    <button type="submit" style="margin-top: 15px;">Publicar Agora</button>
                </form>
            </div>

            <div class="card">
                <h3>Publicações Recentes</h3>
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <?php if (count($allNews) == 0): ?>
                        <p style="color:var(--text-muted); text-align:center; padding:20px;">Nenhuma notícia postada.</p>
                    <?php else: ?>
                        <?php foreach ($allNews as $item): ?>
                            <div class="news-item">
                                <?php if ($item->image_path): ?>
                                    <img src="../assets/uploads/<?php echo $item->image_path; ?>" class="news-thumb">
                                <?php else: ?>
                                    <div class="news-thumb" style="display:flex; align-items:center; justify-content:center; color:#666;">📝</div>
                                <?php endif; ?>

                                <div style="flex:1; min-width: 0;"> <strong style="color:var(--primary); display:block; margin-bottom: 5px;"><?php echo htmlspecialchars($item->title); ?></strong>
                                    <small style="color:var(--text-muted); display:block; margin-bottom: 5px;"><?php echo date('d/m/Y H:i', strtotime($item->created_at)); ?></small>
                                    <p style="font-size:0.85rem; margin: 0; color:#ddd; line-height: 1.4;">
                                        <?php echo nl2br(htmlspecialchars($item->content)); ?>
                                    </p>
                                </div>

                                <a href="?delete=<?php echo $item->id; ?>" onclick="return confirm('Apagar aviso?')" style="color:var(--danger); padding:5px;">🗑️</a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</body>

</html>