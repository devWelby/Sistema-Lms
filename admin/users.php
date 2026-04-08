<?php
// admin/users.php
require '../config/db.php';
require 'auth_admin.php';

$msg = '';

// --- LÓGICA DE EXCLUSÃO ---
if (isset($_GET['delete']) && $_GET['delete'] != $_SESSION['user_id']) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    $msg = "<div class='msg msg-success'>Usuário removido!</div>";
}
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $pdo->prepare("UPDATE users SET active = NOT active WHERE id = ?")->execute([$id]);
    header("Location: users.php");
    exit;
}

// --- LÓGICA DE CADASTRO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $rg = trim($_POST['rg']);   // Ex: 12.345.678-9
    $cpf = trim($_POST['cpf']); // Ex: 111.222.333-44

    // 1. LIMPEZA (Remove pontos e traços para contar)
    $cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);
    $rg_limpo = preg_replace('/[^0-9]/', '', $rg); // Considerando RG apenas números para validação padrão

    // 2. VALIDAÇÃO DE TAMANHO
    $erro_validacao = false;

    if (strlen($cpf_limpo) != 11 && !empty($cpf)) {
        $msg = "<div class='msg msg-error'>CPF inválido! Deve ter exatos 11 números.</div>";
        $erro_validacao = true;
    }
    // Validação RG (Geralmente 9 dígitos para SP/RJ, alguns estados têm 8, mas vamos fixar em 9 conforme pedido de 'padrão')
    elseif (strlen($rg_limpo) != 9 && !empty($rg)) {
        $msg = "<div class='msg msg-error'>RG inválido! Deve ter 9 números (Padrão: 00.000.000-0).</div>";
        $erro_validacao = true;
    }

    if (!$erro_validacao) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->rowCount() > 0) {
            $msg = "<div class='msg msg-error'>E-mail já cadastrado!</div>";
        } else {
            // Upload Foto
            $avatar = null;
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
                if (!is_dir('../assets/uploads/avatars')) mkdir('../assets/uploads/avatars', 0777, true);
                $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                $ext = strtolower($ext);
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true)) {
                    $new_name = 'user_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], '../assets/uploads/avatars/' . $new_name)) {
                        $avatar = $new_name;
                    }
                }
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Insere no banco (RG e CPF salvos com pontuação para ficar bonito)
            $sql = "INSERT INTO users (name, email, password, role, active, avatar, rg, cpf) VALUES (?, ?, ?, 'student', 1, ?, ?, ?)";
            if ($pdo->prepare($sql)->execute([$name, $email, $hash, $avatar, $rg, $cpf])) {
                $msg = "<div class='msg msg-success'>Aluno cadastrado com sucesso!</div>";
            } else {
                $msg = "<div class='msg msg-error'>Erro ao cadastrar.</div>";
            }
        }
    }
}

$students = $pdo->query("SELECT * FROM users WHERE role = 'student' ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Gestão de Alunos</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .user-thumb {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }
    </style>
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>
    <div class="container">
        <div class="flex-between" style="margin-bottom: 20px;">
            <h2>Gestão de Alunos</h2>
            <a href="index.php" class="button btn-sm" style="background: var(--secondary);">Voltar</a>
        </div>

        <?php if ($msg) echo $msg; ?>

        <div class="grid-layout" style="grid-template-columns: 1fr;">

            <div class="card">
                <h3>✨ Novo Aluno</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="grid-layout" style="margin-top:0; gap: 15px;">
                        <div>
                            <label>Foto</label>
                            <input type="file" name="avatar" accept="image/*">
                        </div>
                        <div>
                            <label>Nome Completo</label>
                            <input type="text" name="name" required>
                        </div>
                        <div>
                            <label>E-mail</label>
                            <input type="email" name="email" required>
                        </div>
                        <div>
                            <label>Senha Inicial</label>
                            <input type="password" name="password" required>
                        </div>

                        <div>
                            <label>RG (Apenas números)</label>
                            <input type="text" name="rg" placeholder="00.000.000-0" maxlength="12" oninput="mascaraRG(this)">
                        </div>

                        <div>
                            <label>CPF (Apenas números)</label>
                            <input type="text" name="cpf" placeholder="000.000.000-00" maxlength="14" oninput="mascaraCPF(this)">
                        </div>
                    </div>
                    <button type="submit" style="margin-top: 20px;">Cadastrar Aluno</button>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table width="100%">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Foto</th>
                                <th>Nome</th>
                                <th>Documentos</th>
                                <th style="text-align: right;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s): ?>
                                <tr style="opacity: <?php echo $s->active ? '1' : '0.5'; ?>">
                                    <td><?php echo $s->active ? '✅' : '❌'; ?></td>
                                    <td>
                                        <?php if ($s->avatar): ?>
                                            <img src="../assets/uploads/avatars/<?php echo $s->avatar; ?>" class="user-thumb">
                                        <?php else: ?>
                                            <div class="user-thumb" style="background:#333; display:flex; align-items:center; justify-content:center; color:#fff;">👤</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($s->name); ?></strong><br>
                                        <small><?php echo htmlspecialchars($s->email); ?></small>
                                    </td>
                                    <td>
                                        <small style="color:var(--text-muted);">
                                            CPF: <?php echo $s->cpf; ?><br>RG: <?php echo $s->rg; ?>
                                        </small>
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="edit_user.php?id=<?php echo $s->id; ?>" class="button btn-sm">✏️</a>
                                        <a href="?delete=<?php echo $s->id; ?>" class="button btn-sm" onclick="return confirm('Excluir?');">🗑️</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // MÁSCARA PARA CPF (11 números -> 000.000.000-00)
        function mascaraCPF(i) {
            var v = i.value;
            if (isNaN(v[v.length - 1])) {
                i.value = v.substring(0, v.length - 1);
                return;
            }
            i.setAttribute("maxlength", "14");
            if (v.length == 3 || v.length == 7) i.value += ".";
            if (v.length == 11) i.value += "-";
        }

        // MÁSCARA PARA RG (9 números -> 00.000.000-0)
        function mascaraRG(i) {
            var v = i.value;
            // Impede letras
            if (isNaN(v[v.length - 1])) {
                i.value = v.substring(0, v.length - 1);
                return;
            }

            i.setAttribute("maxlength", "12"); // 12 caracteres totais (9 nums + 3 pontos/traço)

            // Adiciona pontuação: XX.XXX.XXX-X
            if (v.length == 2 || v.length == 6) i.value += ".";
            if (v.length == 10) i.value += "-";
        }
    </script>
</body>

</html>