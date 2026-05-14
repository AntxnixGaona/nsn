<?php
session_start();
require 'config.php';

$cat = isset($_GET['categoria']) ? $_GET['categoria'] : '';

// SERVICIOS
if ($cat) {
    $stmt = $conn->prepare("
        SELECT s.*, u.nombre as alumno
        FROM servicios s
        JOIN usuarios u ON s.alumno_id = u.id
        WHERE s.categoria = ?
    ");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT s.*, u.nombre as alumno
        FROM servicios s
        JOIN usuarios u ON s.alumno_id = u.id
        ORDER BY s.fecha DESC
    ");
}

// INSCRIPCIONES DEL USUARIO
$inscritos = [];

if (isset($_SESSION['usuario'])) {
    $uid = $_SESSION['usuario']['id'];

    $rins = $conn->query("
        SELECT servicio_id 
        FROM inscripciones_servicios 
        WHERE usuario_id = $uid
    ");

    while ($row = $rins->fetch_assoc()) {
        $inscritos[] = $row['servicio_id'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN - Servicios</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family:'Segoe UI', sans-serif;
    background:#0B0B0D;
    color:#F5F5F5;
}

nav {
    background:#1A1C1F;
    border-bottom:1px solid #2A2D31;
    padding:15px 40px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.nav-logo {
    font-size:22px;
    font-weight:800;
    color:#F59E0B;
}

.nav-links {
    display:flex;
    gap:20px;
    align-items:center;
}

.nav-links a {
    color:#9CA3AF;
    text-decoration:none;
}

.nav-links a:hover {
    color:#F59E0B;
}

.btn-mis-servicios {
    background:#F59E0B20;
    border:1px solid #F59E0B40;
    color:#F59E0B !important;
    padding:8px 14px;
    border-radius:8px;
    font-weight:700;
}

.hero {
    background:linear-gradient(135deg,#1A1C1F,#0B0B0D);
    padding:50px;
    text-align:center;
    border-bottom:1px solid #2A2D31;
}

.hero h1 { font-size:38px; }
.hero span { color:#F59E0B; }

.section { padding:30px 40px; }

.grid {
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
    gap:20px;
}

.card {
    background:#1A1C1F;
    border:1px solid #2A2D31;
    border-radius:14px;
    overflow:hidden;
}

.card img {
    width:100%;
    height:180px;
    object-fit:cover;
}

.card-noimg {
    height:180px;
    background:#2A2D31;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:50px;
}

.card-body { padding:18px; }

.card-cat {
    color:#F59E0B;
    font-size:11px;
}

.card-title {
    font-weight:700;
    margin-top:6px;
}

.card-desc {
    font-size:13px;
    color:#9CA3AF;
    margin-top:8px;
}

.card-alumno {
    font-size:12px;
    margin-top:10px;
    color:#9CA3AF;
}

.card-alumno span {
    color:#F59E0B;
}

.card-footer {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:15px;
}

.card-price {
    color:#F59E0B;
    font-weight:800;
}

.btn-contactar {
    background:#F59E0B;
    color:#0B0B0D;
    padding:10px 16px;
    border-radius:8px;
    text-decoration:none;
    font-weight:700;
}

.btn-contactar:hover {
    background:#FFB703;
}

.btn-tu-servicio {
    background:#F59E0B20;
    border:1px solid #F59E0B40;
    color:#F59E0B;
    padding:10px 14px;
    border-radius:8px;
    font-weight:700;
    font-size:13px;
}
</style>
</head>

<body>

<nav>
    <div class="nav-logo">⬡ NSN</div>

    <div class="nav-links">
        <a href="index.php">Tienda</a>

        <?php if (isset($_SESSION['usuario'])): ?>
            <a href="mis_servicios.php" class="btn-mis-servicios">📋 Mis servicios</a>
            <a href="mis_inscripciones.php" class="btn-mis-servicios">🎓 Inscripciones</a>
            <a href="logout.php">Salir</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="hero">
    <h1>Servicios <span>NSN</span></h1>
</div>

<div class="section">

<div class="grid">

<?php while ($s = $result->fetch_assoc()): ?>

<div class="card">

    <?php if ($s['imagen']): ?>
        <img src="<?= $s['imagen'] ?>">
    <?php else: ?>
        <div class="card-noimg">🎓</div>
    <?php endif; ?>

    <div class="card-body">

        <div class="card-cat"><?= $s['categoria'] ?></div>
        <div class="card-title"><?= $s['titulo'] ?></div>
        <div class="card-desc"><?= $s['descripcion'] ?></div>

        <div class="card-alumno">
            Por: <span><?= $s['alumno'] ?></span>
        </div>

        <div class="card-footer">

            <div class="card-price">
                $<?= number_format($s['precio'],2) ?>
            </div>

            <?php if (isset($_SESSION['usuario']) && $s['alumno_id'] == $_SESSION['usuario']['id']): ?>

                <span class="btn-tu-servicio">📌 Tu servicio</span>

            <?php elseif (isset($_SESSION['usuario']) && in_array($s['id'], $inscritos)): ?>

                <a href="ver_servicio.php?id=<?= $s['id'] ?>" class="btn-contactar" style="background:#22C55E;">
                    ✔ Ver curso
                </a>

            <?php else: ?>

                <a href="comprar_servicio.php?id=<?= $s['id'] ?>" class="btn-contactar">
                    Contratar
                </a>

            <?php endif; ?>

        </div>

    </div>
</div>

<?php endwhile; ?>

</div>
</div>

</body>
</html>
