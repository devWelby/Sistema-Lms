<?php
// admin/edit_module.php
require '../config/db.php';
require 'auth_admin.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = (int)$_GET['id'];
$msg = '';

// Buscar dados atuais
$stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ?");
$stmt->execute([$id]);
$module = $stmt->fetch();
if (!$module) {
    header("Location: index.php");
    exit;
}

// Atualizar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $pdo->prepare("UPDATE modules SET title = ? WHERE id = ?")->execute([$title, $id]);
    $msg = "<div class='msg msg-success'>Módulo atualizado com sucesso!</div>";
    $module->title = $title; // Atualiza na tela
}
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Editar Módulo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>
    <div class="container">
        <div class="card" style="max-width: 500px; margin: 0 auto;">
            <a href="index.php" style="color:var(--text-muted); font-size:0.9rem;">&larr; Voltar</a>
            <h2>Editar Módulo</h2>
            <?php if ($msg) echo $msg; ?>
            <form method="POST">
                <label>Nome do Módulo</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($module->title); ?>" required>
                <button type="submit">Salvar Alterações</button>
            </form>
        </div>
    </div>
</body>

</html>