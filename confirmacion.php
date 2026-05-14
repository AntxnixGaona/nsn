<?php
session_start();
if (!isset($_SESSION['orden_exitosa'])) {
    header('Location: index.php');
    exit;
}
unset($_SESSION['orden_exitosa']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Orden confirmada</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #0B0B0D; color: #F5F5F5; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card { background: #1A1C1F; border: 1px solid #22C55E; border-radius: 20px; padding: 50px 40px; text-align: center; max-width: 450px; width: 90%; }
        .icon { font-size: 70px; margin-bottom: 20px; }
        h1 { color: #22C55E; font-size: 26px; margin-bottom: 10px; }
        p { color: #9CA3AF; font-size: 15px; margin-bottom: 8px; }
        .orden-num { color: #F59E0B; font-size: 22px; font-weight: 700; margin: 16px 0; }
        .btn { display: inline-block; background: #F59E0B; color: #0B0B0D; padding: 13px 30px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 15px; margin-top: 20px; }
        .btn:hover { background: #FFB703; }
    </style>
</head>
<body>
<div class="card">
    <div class="icon">✅</div>
    <h1>¡Orden confirmada!</h1>
    <p>Tu pedido ha sido recibido exitosamente.</p>
    <div class="orden-num">¡Gracias por tu compra!</div>
    <p>Recibirás tu producto pronto.</p>
    <a href="index.php" class="btn">Seguir comprando</a>
</div>
</body>
</html>
