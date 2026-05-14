<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

$uid = $_SESSION['usuario']['id'];

/* =========================
   OBTENER INSCRIPCIONES
========================= */
$result = $conn->query("
    SELECT 
        i.*,
        s.id AS servicio_id,
        s.titulo,
        s.descripcion,
        s.imagen,
        s.precio,
        s.categoria,
        u.nombre AS alumno
    FROM inscripciones_servicios i
    INNER JOIN servicios s ON i.servicio_id = s.id
    INNER JOIN usuarios u ON s.alumno_id = u.id
    WHERE i.usuario_id = $uid
    ORDER BY i.id DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mis Inscripciones - NSN</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'Segoe UI', sans-serif;
    background:#0B0B0D;
    color:#F5F5F5;
}

/* NAV */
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

.nav-links a {
    color:#9CA3AF;
    text-decoration:none;
    margin-left:15px;
}

.nav-links a:hover {
    color:#F59E0B;
}

/* HEADER */
.header {
    padding:40px;
    text-align:center;
}

.header h1 {
    font-size:32px;
}

.header span {
    color:#F59E0B;
}

/* GRID */
.grid {
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
    gap:20px;
    padding:0 40px 40px;
}

/* CARD */
.card {
    background:#1A1C1F;
    border:1px solid #2A2D31;
    border-radius:14px;
    overflow:hidden;
    transition:.2s;
}

.card:hover {
    border-color:#F59E0B;
    transform:translateY(-3px);
}

.card img {
    width:100%;
    height:170px;
    object-fit:cover;
}

.card-noimg {
    height:170px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#2A2D31;
    font-size:40px;
}

.card-body {
    padding:15px;
}

.cat {
    font-size:11px;
    color:#F59E0B;
    text-transform:uppercase;
}

.title {
    font-size:16px;
    font-weight:700;
    margin-top:5px;
}

.desc {
    font-size:13px;
    color:#9CA3AF;
    margin-top:8px;
    display:-webkit-box;
    -webkit-line-clamp:3;
    -webkit-box-orient:vertical;
    overflow:hidden;
}

.footer {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:12px;
}

.price {
    color:#F59E0B;
    font-weight:800;
}

/* BOTÓN */
.btn {
    padding:8px 12px;
    border-radius:8px;
    text-decoration:none;
    font-weight:700;
    font-size:13px;
    display:inline-block;
    background:#22C55E;
    color:#0B0B0D;
}

.empty {
    text-align:center;
    padding:80px;
    color:#9CA3AF;
}
</style>
</head>

<body>

<nav>
    <div class="nav-logo">⬡ NSN</div>
    <div class="nav-links">
        <a href="servicios.php">← Volver a servicios</a>
    </div>
</nav>

<div class="header">
    <h1>📚 Mis <span>Inscripciones</span></h1>
    <p style="color:#9CA3AF">Cursos que ya compraste</p>
</div>

<?php if ($result->num_rows == 0): ?>

    <div class="empty">
        <h2>No tienes inscripciones aún</h2>
        <p>Compra un curso para verlo aquí</p>
    </div>

<?php else: ?>

<div class="grid">

<?php while ($r = $result->fetch_assoc()): ?>

    <div class="card">

        <?php if ($r['imagen']): ?>
            <img src="<?= $r['imagen'] ?>">
        <?php else: ?>
            <div class="card-noimg">🎓</div>
        <?php endif; ?>

        <div class="card-body">

            <div class="cat"><?= $r['categoria'] ?></div>
            <div class="title"><?= $r['titulo'] ?></div>

            <div class="desc">
                <?= $r['descripcion'] ?>
            </div>

            <div class="footer">

                <div class="price">
                    $<?= number_format($r['precio'],2) ?>
                </div>

                <a href="ver_servicio.php?id=<?= $r['servicio_id'] ?>" class="btn">
                    Ver curso
                </a>

            </div>

        </div>

    </div>

<?php endwhile; ?>

</div>

<?php endif; ?>

</body>
</html>

