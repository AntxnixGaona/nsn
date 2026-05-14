<?php
session_start();
require 'config.php';

if (isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (str_ends_with($email, '@tectijuana.edu.mx')) {
        $rol = 'alumno';
    } else {
        $rol = 'cliente';
    }

    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nombre, $email, $pass, $rol);

    if ($stmt->execute()) {
        header('Location: login.php');
        exit;
    } else {
        $error = 'El correo ya está registrado';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN - Registro</title>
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
.hint { font-size: 11px; color: #9CA3AF; margin-top: 5px; }
.hint span { color: #F59E0B; }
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
    <div class="subtitle">Crea tu cuenta</div>
    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Nombre completo</label>
            <input type="text" name="nombre" required autofocus>
        </div>
        <div class="form-group">
            <label>Correo electrónico</label>
            <input type="email" name="email" required>
            <div class="hint">Usa tu correo <span>@tectijuana.edu.mx</span> para registrarte como alumno</div>
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn">Crear cuenta</button>
    </form>
    <div class="links">
        ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
    </div>
</div>
</body>
</html>
