<?php
// login.php
require 'config/db.php';

function clearRememberCookie()
{
    setcookie('lms_user', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function buildRememberToken($userId, $passwordHash)
{
    $signature = hash_hmac('sha256', $userId . ':' . $passwordHash, LMS_REMEMBER_SECRET);
    return $userId . ':' . $signature;
}

function validateRememberToken($cookieValue)
{
    $parts = explode(':', (string)$cookieValue, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) {
        return null;
    }

    return ['id' => (int)$parts[0], 'signature' => $parts[1]];
}

// VERIFICAR COOKIE
if (!isset($_SESSION['user_id']) && isset($_COOKIE['lms_user'])) {
    $cookieData = validateRememberToken($_COOKIE['lms_user']);

    if ($cookieData) {
        $stmt = $pdo->prepare("SELECT id, name, password, role, active FROM users WHERE id = :id");
        $stmt->execute([':id' => $cookieData['id']]);
        $user = $stmt->fetch();

        $expectedToken = $user ? buildRememberToken($user->id, $user->password) : '';
        if ($user && hash_equals($expectedToken, $_COOKIE['lms_user'])) {
            if ($user->role === 'student' && $user->active == 0) {
                clearRememberCookie();
            } else {
                $_SESSION['user_id'] = $user->id;
                $_SESSION['user_name'] = $user->name;
                $_SESSION['user_role'] = $user->role;
                if ($user->role === 'admin') header("Location: admin/index.php");
                else header("Location: dashboard.php");
                exit;
            }
        } else {
            clearRememberCookie();
        }
    } else {
        clearRememberCookie();
    }
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $password = (string)($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user->password)) {
        if ($user->role === 'student' && $user->active == 0) {
            $erro = "Acesso suspenso. Contate a administração.";
        } else {
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->name;
            $_SESSION['user_role'] = $user->role;

            $pdo->prepare("INSERT INTO access_logs (user_id, ip_address) VALUES (?, ?)")
                ->execute([$user->id, $_SERVER['REMOTE_ADDR'] ?? null]);

            if ($remember) {
                setcookie('lms_user', buildRememberToken($user->id, $user->password), [
                    'expires' => time() + (86400 * 30),
                    'path' => '/',
                    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            } else {
                clearRememberCookie();
            }

            if ($user->role === 'admin') header("Location: admin/index.php");
            else header("Location: dashboard.php");
            exit;
        }
    } else {
        $erro = "Credenciais inválidas.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AMUSP</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Ajuste fino para o ícone do olho ficar perfeito */
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 42px;
            /* Centraliza verticalmente no input */
            cursor: pointer;
            color: var(--text-muted);
            background: none;
            border: none;
            padding: 0;
            display: flex;
            align-items: center;
        }

        .toggle-password:hover {
            color: var(--primary);
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="login-box">
            <img src="assets/img/logo.png" alt="Brasão GCM" class="login-logo" style="max-width: 100px; height: auto; margin-bottom: 15px;">

            <h2 style="color: var(--primary); margin-bottom: 5px; text-transform: uppercase; font-size: 1.2rem; line-height: 1.4;">
                Academia Municipal<br>de Segurança Pública
            </h2>
            <p style="color: var(--text-muted); margin-bottom: 25px; font-size: 0.9rem;">Portal de Ensino e Capacitação</p>

            <?php if ($erro): ?>
                <div class="msg msg-error" style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5; padding: 10px; border-radius: 4px; margin-bottom: 15px;"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div style="text-align: left;">
                    <label>Identificação (E-mail)</label>
                    <input type="email" name="email" placeholder="exemplo@gcm.gov.br" required>
                </div>

                <div style="text-align: left;" class="password-container">
                    <label>Senha de Acesso</label>
                    <input type="password" name="password" id="passInput" placeholder="Sua senha" required>

                    <span class="toggle-password" onclick="togglePass()" title="Ver senha">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </span>
                </div>

                <div class="remember-box" style="display:flex; align-items:center; gap:10px; color:var(--text-muted); margin-bottom:20px;">
                    <input type="checkbox" name="remember" id="remember" style="width:auto; margin:0;">
                    <label for="remember" style="margin:0; cursor:pointer; font-weight:400;">Manter conectado</label>
                </div>

                <button type="submit">ACESSAR PORTAL</button>
            </form>
        </div>
    </div>

    <script>
        function togglePass() {
            var input = document.getElementById('passInput');
            if (input.type === "password") {
                input.type = "text";
            } else {
                input.type = "password";
            }
        }
    </script>
</body>

</html>