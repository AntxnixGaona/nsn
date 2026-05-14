<?php
session_start();
require 'config.php';

if (!isset($_GET['id'])) {
    header('Location: servicios.php');
    exit;
}

$id = $_GET['id'];
$servicio = $conn->query("SELECT s.*, u.nombre as alumno, u.email as alumno_email FROM servicios s JOIN usuarios u ON s.alumno_id = u.id WHERE s.id = $id")->fetch_assoc();

if (!$servicio) {
    header('Location: servicios.php');
    exit;
}

$uid = $_SESSION['usuario']['id'] ?? null;
$yaInscrito = false;
if ($uid) {
    $check = $conn->query("SELECT id FROM inscripciones_servicios WHERE usuario_id=$uid AND servicio_id=$id");
    if ($check && $check->num_rows > 0) $yaInscrito = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN - <?= $servicio['titulo'] ?></title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', sans-serif; background: #0B0B0D; color: #F5F5F5; }
nav { background: #1A1C1F; border-bottom: 1px solid #2A2D31; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
.nav-logo { font-size: 22px; font-weight: 800; color: #F59E0B; }
.nav-links { display: flex; gap: 20px; }
.nav-links a { color: #9CA3AF; text-decoration: none; font-size: 14px; }
.nav-links a:hover { color: #F59E0B; }
.main { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
.back { color: #9CA3AF; text-decoration: none; font-size: 14px; display: inline-block; margin-bottom: 25px; }
.back:hover { color: #F59E0B; }
.detail { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
.detail-img { border-radius: 16px; overflow: hidden; }
.detail-img img { width: 100%; height: 350px; object-fit: cover; }
.detail-img .noimg { height: 350px; background: #2A2D31; display: flex; align-items: center; justify-content: center; font-size: 80px; border-radius: 16px; }
.detail-info { display: flex; flex-direction: column; gap: 15px; }
.badge-cat { display: inline-block; background: #F59E0B20; color: #F59E0B; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
.detail-title { font-size: 28px; font-weight: 800; line-height: 1.2; }
.detail-alumno { display: flex; align-items: center; gap: 10px; }
.alumno-avatar { width: 36px; height: 36px; background: #F59E0B; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #0B0B0D; font-size: 14px; }
.alumno-name { font-size: 14px; color: #9CA3AF; }
.alumno-name span { color: #F5F5F5; font-weight: 600; }
.detail-price { font-size: 36px; font-weight: 800; color: #F59E0B; }
.detail-price small { font-size: 14px; color: #9CA3AF; font-weight: 400; }
.divider { border: none; border-top: 1px solid #2A2D31; }
.detail-desc h3 { font-size: 16px; font-weight: 700; margin-bottom: 10px; }
.detail-desc p { color: #9CA3AF; font-size: 14px; line-height: 1.7; }
.detail-contact { background: #1A1C1F; border: 1px solid #2A2D31; border-radius: 12px; padding: 18px; }
.detail-contact h4 { font-size: 13px; color: #9CA3AF; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
.detail-contact p { color: #F59E0B; font-weight: 600; font-size: 14px; }
.btn-contratar { width: 100%; background: #F59E0B; color: #0B0B0D; border: none; padding: 15px; border-radius: 12px; font-size: 16px; font-weight: 800; cursor: pointer; text-decoration: none; display: block; text-align: center; transition: background 0.2s; }
.btn-contratar:hover { background: #FFB703; }
.badge-inscrito { width: 100%; background: #22C55E20; border: 1px solid #22C55E40; color: #22C55E; padding: 15px; border-radius: 12px; font-size: 15px; font-weight: 700; text-align: center; }
.btn-login { width: 100%; background: transparent; color: #9CA3AF; border: 1px solid #2A2D31; padding: 15px; border-radius: 12px; font-size: 14px; text-decoration: none; display: block; text-align: center; }
.btn-login:hover { border-color: #F59E0B; color: #F59E0B; }
</style>
</head>
<body>

<nav>
    <div class="nav-logo">⬡ NSN</div>
    <div class="nav-links">
        <a href="index.php">🏠 Tienda</a>
        <a href="servicios.php">🎓 Servicios</a>
        <?php if (isset($_SESSION['usuario'])): ?>
            <a href="carrito.php">🛒 Carrito</a>
            <a href="logout.php">Salir</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="main">
    <a href="servicios.php" class="back">← Volver a servicios</a>

    <div class="detail">
        <div class="detail-img">
            <?php if ($servicio['imagen']): ?>
                <img src="<?= $servicio['imagen'] ?>" alt="<?= $servicio['titulo'] ?>">
            <?php else: ?>
                <div class="noimg">🎓</div>
            <?php endif; ?>
        </div>

        <div class="detail-info">
            <span class="badge-cat"><?= $servicio['categoria'] ?></span>
            <div class="detail-title"><?= $servicio['titulo'] ?></div>

            <div class="detail-alumno">
                <div class="alumno-avatar"><?= strtoupper(substr($servicio['alumno'], 0, 1)) ?></div>
                <div class="alumno-name">Ofrecido por <span><?= $servicio['alumno'] ?></span></div>
            </div>

            <div class="detail-price">
                $<?= number_format($servicio['precio'], 2) ?>
                <small>/ por sesión</small>
            </div>

            <hr class="divider">

            <div class="detail-contact">
                <h4>Contacto</h4>
                <p>📧 <?= $servicio['alumno_email'] ?></p>
            </div>

            <?php if (!isset($_SESSION['usuario'])): ?>
                <a href="login.php" class="btn-login">🔒 Inicia sesión para contratar</a>
            <?php elseif ($yaInscrito): ?>
                <div class="badge-inscrito">✅ Ya estás inscrito en este servicio</div>
            <?php else: ?>
                <a href="comprar_servicio.php?id=<?= $servicio['id'] ?>" class="btn-contratar">Contratar servicio</a>
            <?php endif; ?>
        </div>
    </div>

    <br><br>
    <div class="detail-desc">
        <h3>Descripción del servicio</h3>
        <p><?= nl2br($servicio['descripcion']) ?></p>
    </div>
</div>

</body>
</html>

