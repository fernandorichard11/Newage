<?php
session_start();
include 'config.php';

// Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_id']);
    session_destroy();
    header('Location: admin_login.php');
    exit;
}

// Config segurança
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_secure', 1); // HTTPS

if (isset($_SESSION['admin_id'])) {
    header('Location: admin.php');
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection
    if (!hash_equals($_POST['csrf_token'], $_SESSION['csrf_token'] ?? '')) {
        $erro = 'Token inválido!';
    } else {
        $usuario = mysqli_real_escape_string($conn, $_POST['usuario']);
        $senha = $_POST['senha'];
        
        $stmt = mysqli_prepare($conn, "SELECT id, usuario, senha, ativo FROM admins WHERE usuario = ?");
        mysqli_stmt_bind_param($stmt, "s", $usuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($admin = mysqli_fetch_assoc($result)) {
            if ($admin['ativo'] && password_verify($senha, $admin['senha'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_usuario'] = $admin['usuario'];
                $_SESSION['admin_login_time'] = time();
                
                // Atualiza último acesso
                mysqli_query($conn, "UPDATE admins SET ultimo_acesso = CURRENT_TIMESTAMP WHERE id = {$admin['id']}");
                
                // Log de acesso
                mysqli_query($conn, "INSERT INTO admin_logs (admin_id, ip, user_agent) VALUES ({$admin['id']}, '" . $_SERVER['REMOTE_ADDR'] . "', '" . mysqli_real_escape_string($conn, $_SERVER['HTTP_USER_AGENT']) . "')");
                
                header('Location: admin.php');
                exit;
            } else {
                $erro = 'Usuário inativo ou senha incorreta!';
            }
        } else {
            $erro = 'Usuário não encontrado!';
        }
        mysqli_stmt_close($stmt);
    }
}

// Gera CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title>Admin Login - Loja Gamer</title>
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'">
    <style>
        body { background: linear-gradient(135deg, #1a1a1a, #2d1b69); font-family: Arial; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-form { background: rgba(0,0,0,0.8); padding: 40px; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.5); width: 350px; }
        h2 { color: #ff4500; text-align: center; margin-bottom: 30px; }
        input { width: 100%; padding: 15px; margin: 10px 0; background: #333; color: #fff; border: 2px solid #444; border-radius: 8px; box-sizing: border-box; font-size: 16px; }
        input:focus { border-color: #ff4500; outline: none; }
        .btn-login { background: linear-gradient(45deg, #ff4500, #ff6b35); border: none; cursor: pointer; font-weight: bold; transition: transform 0.2s; }
        .btn-login:hover { transform: translateY(-2px); }
        .erro { background: #ff4444; color: white; padding: 12px; border-radius: 5px; margin: 15px 0; text-align: center; }
        .rodape { text-align: center; color: #ccc; margin-top: 20px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="login-form">
        <h2>🔐 Painel Administrativo</h2>
        <?php if ($erro): ?>
            <div class="erro"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="text" name="usuario" placeholder="Usuário" maxlength="50" required autofocus>
            <input type="password" name="senha" placeholder="Senha" required>
            <button type="submit" class="btn-login">Acessar Sistema</button>
        </form>
        <div class="rodape">
            <small>Admin padrão: admin / admin2026</small>
        </div>
    </div>
</body>
</html>
