<?php
session_start();
require 'config.php';

if (isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['usuario'] = $user;
        if ($user['rol'] === 'admin') {
            header('Location: admin.php');
        } else {
            header('Location: index.php');
        }
        exit;
    } else {
        $error = 'Correo o contraseña incorrectos';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN - Iniciar sesión</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', sans-serif; background: #0B0B0D; color: #F5F5F5; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
.box { background: #1A1C1F; border: 1px solid #2A2D31; border-radius: 16px; padding: 40px; width: 100%; max-width: 400px; }
.logo { font-size: 28px; font-weight: 800; color: #F59E0B; text-align: center; margin-bottom: 8px; letter-spacing: 2px; }
.subtitle { text-align: center; color: #9CA3AF; font-size: 14px; margin-bottom: 30px; }
.error { background: #EF444420; border: 1px solid #EF444440; color: #EF4444; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-size: 12px; color: #9CA3AF; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
.form-group input { width: 100%; background: #0B0B0D; border: 1px solid #2A2D31; color: #F5F5F5; padding: 12px 14px; border-radius: 8px; font-size: 14px; outline: none; transition: border 0.2s; }
.form-group input:focus { border-color: #F59E0B; }
.btn { width: 100%; background: #F59E0B; color: #0B0B0D; border: none; padding: 13px; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; transition: background 0.2s; }
.btn:hover { background: #FFB703; }
.links { text-align: center; margin-top: 20px; font-size: 13px; color: #9CA3AF; }
.links a { color: #F59E0B; text-decoration: none; }
.links a:hover { color: #FFB703; }
</style>
</head>
<body>
<div class="box">
    <div class="logo">⬡ NSN</div>
    <div class="subtitle">Inicia sesión en tu cuenta</div>
    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Correo electrónico</label>
            <input type="email" name="email" required autofocus>
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn">Entrar</button>
    </form>
    <div class="links">
        ¿No tienes cuenta? <a href="register.php">Regístrate</a>
    </div>
</div>
</body>
</html>
