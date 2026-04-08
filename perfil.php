<?php
// perfil.php
require 'config/db.php';
require 'includes/protect.php';

$msg = '';
$user_id = $_SESSION['user_id'];

// Buscar dados completos
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. ALTERAR FOTO
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        if (!is_dir('assets/uploads/avatars')) mkdir('assets/uploads/avatars', 0777, true);

        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true)) {
            $msg = "<div class='msg msg-error'>Formato de imagem inválido.</div>";
        } else {
            // Remove antiga
            if ($user->avatar && file_exists("assets/uploads/avatars/" . $user->avatar)) {
                unlink("assets/uploads/avatars/" . $user->avatar);
            }

            $new_name = 'user_' . bin2hex(random_bytes(8)) . '.' . $ext;

            if (move_uploaded_file($_FILES['avatar']['tmp_name'], "assets/uploads/avatars/$new_name")) {
                $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?")->execute([$new_name, $user_id]);
                $user->avatar = $new_name; // Atualiza visualização
                $msg = "<div class='msg msg-success'>Foto de perfil atualizada!</div>";
            }
        }
    }

    // 2. ALTERAR SENHA
    if (!empty($_POST['new_password'])) {
        $current_pass = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        if (password_verify($current_pass, $user->password)) {
            if ($new_pass === $confirm_pass && strlen($new_pass) >= 6) {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user_id]);
                $msg = "<div class='msg msg-success'>Senha alterada com sucesso!</div>";
            } else {
                $msg = "<div class='msg msg-error'>Senhas não conferem ou muito curtas.</div>";
            }
        } else {
            $msg = "<div class='msg msg-error'>Senha atual incorreta.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <title>Meu Perfil - AMUSP</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
        }

        .readonly-field {
            background: rgba(0, 0, 0, 0.3);
            color: #aaa;
            cursor: not-allowed;
            border-color: #333;
        }
    </style>
</head>

<body>

    <header>
        <div class="header-content">
            <a href="dashboard.php" class="logo-area">
                <img src="assets/img/logo.png" class="logo-img">
                <div class="logo-text">AMUSP<span>Meu Perfil</span></div>
            </a>
            <nav class="nav-links">
                <a href="dashboard.php" class="button btn-sm btn-outline">&larr; Voltar ao Painel</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="card" style="max-width: 500px; margin: 30px auto;">

            <?php if ($msg) echo $msg; ?>

            <div style="text-align: center; margin-bottom: 30px;">
                <?php if ($user->avatar): ?>
                    <img src="assets/uploads/avatars/<?php echo $user->avatar; ?>" class="profile-img">
                <?php else: ?>
                    <div class="profile-img" style="background:#333; display:inline-flex; align-items:center; justify-content:center; color:#fff; font-size:3rem; margin:0 auto;">👮</div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" style="margin-top: 15px;">
                    <label for="fileUpload" class="button btn-sm" style="width:auto; display:inline-block; margin:0;">📷 Alterar Foto</label>
                    <input type="file" id="fileUpload" name="avatar" style="display:none;" onchange="this.form.submit()">
                </form>
            </div>

            <form method="POST">
                <label>Nome Completo</label>
                <input type="text" value="<?php echo htmlspecialchars($user->name); ?>" class="readonly-field" readonly>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label>RG (Não editável)</label>
                        <input type="text" value="<?php echo htmlspecialchars($user->rg ?? '---'); ?>" class="readonly-field" readonly>
                    </div>
                    <div>
                        <label>CPF (Não editável)</label>
                        <input type="text" value="<?php echo htmlspecialchars($user->cpf ?? '---'); ?>" class="readonly-field" readonly>
                    </div>
                </div>

                <hr style="border:0; border-top:1px solid var(--border); margin: 25px 0;">

                <h3 style="color:white; margin-bottom: 15px;">Alterar Senha</h3>

                <label>Senha Atual</label>
                <input type="password" name="current_password">

                <label>Nova Senha</label>
                <input type="password" name="new_password" placeholder="Mínimo 6 caracteres">

                <label>Confirmar Nova Senha</label>
                <input type="password" name="confirm_password">

                <button type="submit">Salvar Nova Senha</button>
            </form>
        </div>
    </div>
</body>

</html>