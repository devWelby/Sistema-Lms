<?php
// admin/edit_user.php
require '../config/db.php';
require 'auth_admin.php';

if (!isset($_GET['id'])) header("Location: users.php");
$id = (int)$_GET['id'];
$msg = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();
if (!$student) header("Location: users.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $rg = $_POST['rg'];
    $cpf = $_POST['cpf'];
    $new_pass = $_POST['password'];

    // Lógica da Foto
    $avatar = $student->avatar;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        if ($avatar && file_exists("../assets/uploads/avatars/$avatar")) {
            unlink("../assets/uploads/avatars/$avatar");
        }
        if (!is_dir('../assets/uploads/avatars')) mkdir('../assets/uploads/avatars', 0777, true);

        $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $new_name = 'user_' . md5(time() . $email) . '.' . $ext;
        move_uploaded_file($_FILES['avatar']['tmp_name'], "../assets/uploads/avatars/$new_name");
        $avatar = $new_name;
    }

    // Lógica da Senha
    if (!empty($new_pass)) {
        $hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET name=?, email=?, password=?, avatar=?, rg=?, cpf=? WHERE id=?";
        $params = [$name, $email, $hash, $avatar, $rg, $cpf, $id];
    } else {
        $sql = "UPDATE users SET name=?, email=?, avatar=?, rg=?, cpf=? WHERE id=?";
        $params = [$name, $email, $avatar, $rg, $cpf, $id];
    }

    try {
        $pdo->prepare($sql)->execute($params);
        $msg = "<div class='msg msg-success'>Dados atualizados!</div>";
        // Recarregar dados
        $stmt->execute([$id]);
        $student = $stmt->fetch();
    } catch (PDOException $e) {
        $msg = "<div class='msg msg-error'>Erro ao atualizar. Email duplicado?</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Editar Aluno</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .curr-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-bottom: 10px;
        }
    </style>
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>
    <div class="container">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <a href="users.php" style="color:var(--text-muted);">&larr; Voltar</a>
            <h2>Editar Aluno</h2>
            <?php if ($msg) echo $msg; ?>

            <form method="POST" enctype="multipart/form-data">

                <div style="text-align: center;">
                    <?php if ($student->avatar): ?>
                        <img src="../assets/uploads/avatars/<?php echo $student->avatar; ?>" class="curr-img">
                    <?php else: ?>
                        <div class="curr-img" style="background:#333; display:inline-flex; align-items:center; justify-content:center; color:#fff; font-size:2rem;">👤</div>
                    <?php endif; ?>
                    <br>
                    <label style="cursor: pointer; color: var(--primary);">
                        Trocar Foto
                        <input type="file" name="avatar" style="display:none;" onchange="alert('Foto selecionada! Salve para aplicar.')">
                    </label>
                </div>

                <label>Nome Completo</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($student->name); ?>" required>

                <label>E-mail</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($student->email); ?>" required>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label>RG</label>
                        <input type="text" name="rg" value="<?php echo htmlspecialchars($student->rg ?? ''); ?>">
                    </div>
                    <div>
                        <label>CPF</label>
                        <input type="text" name="cpf" value="<?php echo htmlspecialchars($student->cpf ?? ''); ?>">
                    </div>
                </div>

                <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 8px; margin-top: 15px;">
                    <label style="color: var(--primary);">Alterar Senha (Opcional)</label>
                    <input type="password" name="password" placeholder="Deixe em branco para manter a atual">
                </div>

                <button type="submit" style="margin-top: 20px;">Salvar Alterações</button>
            </form>
        </div>
    </div>
</body>

</html>