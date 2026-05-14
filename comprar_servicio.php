<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: servicios.php');
    exit;
}

$sid = intval($_GET['id']);
$uid = $_SESSION['usuario']['id'];

$r = $conn->query("
    SELECT s.*, u.nombre as alumno
    FROM servicios s
    JOIN usuarios u ON s.alumno_id = u.id
    WHERE s.id = $sid
");

$servicio = $r->fetch_assoc();

if (!$servicio) {
    header('Location: servicios.php');
    exit;
}

$error = "";

if (isset($_POST['pagar'])) {

    $numero = trim($_POST['numero_tarjeta']);
    $nombre  = trim($_POST['nombre_tarjeta']);
    $exp     = trim($_POST['exp']);
    $cvv     = trim($_POST['cvv']);

    if (strlen(preg_replace('/\s+/', '', $numero)) < 16) {
        $error = "Número de tarjeta inválido";
    } elseif (strlen($nombre) < 3) {
        $error = "Nombre inválido";
    } elseif (!preg_match('/^\d{2}\/\d{2}$/', $exp)) {
        $error = "Fecha inválida (MM/AA)";
    } elseif (strlen($cvv) < 3) {
        $error = "CVV inválido";
    } else {

        $total = floatval($servicio['precio']);

        $conn->query("
            INSERT INTO inscripciones_servicios
            (usuario_id, servicio_id, total, metodo_envio)
            VALUES
            ($uid, $sid, $total, 'tarjeta')
        ");

        header('Location: servicios.php');
        exit;
    }
}

$precio = floatval($servicio['precio']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Pago Servicio — NSN</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:Segoe UI; background:#0B0B0D; color:#F5F5F5; }

.navbar {
    background:#1A1C1F;
    border-bottom:1px solid #2A2D31;
    padding:16px 30px;
    display:flex;
    justify-content:space-between;
}

.navbar a { color:#9CA3AF; text-decoration:none; }
.navbar a:hover { color:#F59E0B; }

.container { max-width:900px; margin:auto; padding:30px 20px; }

.card {
    background:#1A1C1F;
    border:1px solid #2A2D31;
    border-radius:14px;
    padding:24px;
    margin-bottom:20px;
}

h2 { color:#F59E0B; margin-bottom:15px; }

.servicio-box { display:flex; gap:20px; }

.servicio-box img {
    width:120px;
    height:120px;
    border-radius:12px;
    object-fit:cover;
    border:1px solid #2A2D31;
}

.precio {
    color:#F59E0B;
    font-size:22px;
    font-weight:800;
    margin-top:10px;
}

input {
    width:100%;
    background:#0B0B0D;
    border:1px solid #2A2D31;
    padding:12px;
    border-radius:8px;
    color:#F5F5F5;
    margin-top:6px;
}

label {
    font-size:12px;
    color:#9CA3AF;
    display:block;
    margin-top:12px;
}

.btn {
    width:100%;
    background:#F59E0B;
    color:#0B0B0D;
    border:none;
    padding:14px;
    border-radius:10px;
    font-weight:700;
    margin-top:15px;
    cursor:pointer;
}

.btn:hover { background:#FFB703; }

.error {
    background:#EF444420;
    border:1px solid #EF4444;
    color:#EF4444;
    padding:10px;
    border-radius:10px;
    margin-bottom:10px;
}
</style>
</head>

<body>

<div class="navbar">
    <a href="servicios.php">← Volver</a>
    <span style="color:#F59E0B;font-weight:700">Pago seguro</span>
</div>

<div class="container">

<div class="card">
    <h2>📘 Servicio</h2>

    <div class="servicio-box">
        <?php if ($servicio['imagen']): ?>
            <img src="<?= $servicio['imagen'] ?>">
        <?php else: ?>
            <div style="width:120px;height:120px;background:#2A2D31;border-radius:12px;display:flex;align-items:center;justify-content:center;">🎓</div>
        <?php endif; ?>

        <div>
            <h3><?= $servicio['titulo'] ?></h3>
            <p style="color:#9CA3AF"><?= $servicio['descripcion'] ?></p>
            <p style="margin-top:8px;">Por <b style="color:#F59E0B"><?= $servicio['alumno'] ?></b></p>
            <div class="precio">$<?= number_format($precio,2) ?></div>
        </div>
    </div>
</div>

<form method="POST">

<div class="card">
    <h2>💳 Datos de tarjeta</h2>

    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <label>Número de tarjeta</label>
    <input
        type="text"
        name="numero_tarjeta"
        maxlength="19"
        placeholder="1234 5678 9012 3456"
        oninput="formatCard(this)"
        required
    >

    <label>Nombre del titular</label>
    <input type="text" name="nombre_tarjeta" required>

    <label>Fecha vencimiento (MM/AA)</label>
    <input
        type="text"
        name="exp"
        maxlength="5"
        placeholder="MM/AA"
        oninput="formatExp(this)"
        required
    >

    <label>CVV</label>
    <input type="password" name="cvv" maxlength="4" required>

    <button class="btn" name="pagar">
        🔒 Confirmar pago e inscripción
    </button>
</div>

</form>

</div>

<script>
function formatCard(input) {
    let value = input.value.replace(/\D/g, '').substring(0, 16);
    let formatted = value.replace(/(.{4})/g, '$1 ').trim();
    input.value = formatted;
}

function formatExp(input) {
    let value = input.value.replace(/\D/g, '').substring(0, 4);
    if (value.length >= 3) {
        input.value = value.substring(0,2) + '/' + value.substring(2);
    } else {
        input.value = value;
    }
}
</script>

</body>
</html>
