<?php
// admin/library.php
require '../config/db.php';
require 'auth_admin.php';

$msg = '';

// 1. UPLOAD DE ARQUIVO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $category = $_POST['category'];

    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
        // Aceitar apenas PDF, DOC, DOCX
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf', 'doc', 'docx'])) {
            if (!is_dir('../assets/uploads/library')) mkdir('../assets/uploads/library', 0777, true);

            $new_name = 'doc_' . md5(time()) . '.' . $ext;
            if (move_uploaded_file($_FILES['file']['tmp_name'], '../assets/uploads/library/' . $new_name)) {
                $stmt = $pdo->prepare("INSERT INTO library (title, category, file_path) VALUES (?, ?, ?)");
                $stmt->execute([$title, $category, $new_name]);
                $msg = "<div class='msg msg-success'>Arquivo publicado na biblioteca!</div>";
            } else {
                $msg = "<div class='msg msg-error'>Erro ao salvar arquivo.</div>";
            }
        } else {
            $msg = "<div class='msg msg-error'>Formato inválido! Apenas PDF ou Word.</div>";
        }
    }
}

// 2. EXCLUIR ARQUIVO
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT file_path FROM library WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetch();

    if ($file && file_exists("../assets/uploads/library/" . $file->file_path)) {
        unlink("../assets/uploads/library/" . $file->file_path);
    }
    $pdo->prepare("DELETE FROM library WHERE id = ?")->execute([$id]);
    $msg = "<div class='msg msg-success'>Arquivo removido.</div>";
}

$docs = $pdo->query("SELECT * FROM library ORDER BY category ASC, title ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Gerenciar Biblioteca</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>

    <div class="container">
        <div class="flex-between">
            <h2>📚 Biblioteca Digital</h2>
            <a href="index.php" class="button btn-sm" style="background:var(--secondary)">Voltar</a>
        </div>

        <?php if ($msg) echo $msg; ?>

        <div class="grid-layout">
            <div class="card">
                <h3>Novo Documento</h3>
                <form method="POST" enctype="multipart/form-data">
                    <label>Título do Documento</label>
                    <input type="text" name="title" placeholder="Ex: Código Penal Comentado" required>

                    <label>Categoria</label>
                    <select name="category">
                        <option value="Legislacao">Legislação</option>
                        <option value="POPs">POPs (Procedimentos)</option>
                        <option value="Manuais">Manuais Técnicos</option>
                        <option value="Outros">Outros</option>
                    </select>

                    <label>Arquivo (PDF ou Word)</label>
                    <input type="file" name="file" accept=".pdf,.doc,.docx" required>

                    <button type="submit">Adicionar à Biblioteca</button>
                </form>
            </div>

            <div class="card">
                <h3>Acervo Disponível</h3>
                <?php if (count($docs) == 0): ?>
                    <p style="color:var(--text-muted)">Nenhum documento.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table width="100%">
                            <thead>
                                <tr>
                                    <th>Categoria</th>
                                    <th>Título</th>
                                    <th>Ação</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docs as $d): ?>
                                    <tr>
                                        <td><span style="background:var(--primary); color:#000; padding:2px 6px; border-radius:4px; font-size:0.7rem; font-weight:bold;"><?php echo $d->category; ?></span></td>
                                        <td><?php echo htmlspecialchars($d->title); ?></td>
                                        <td>
                                            <a href="../assets/uploads/library/<?php echo $d->file_path; ?>" target="_blank" style="margin-right:10px;">📄 Ver</a>
                                            <a href="?delete=<?php echo $d->id; ?>" onclick="return confirm('Excluir?')" style="color:var(--danger)">🗑️</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>