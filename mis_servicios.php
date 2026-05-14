<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}

$uid = $_SESSION['usuario']['id'];

/* ELIMINAR SERVICIO */
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];

    $conn->query("DELETE FROM servicios WHERE id=$id AND alumno_id=$uid");

    header("Location: mis_servicios.php");
    exit;
}

/* TRAER MIS SERVICIOS */
$servicios = $conn->query("
    SELECT *
    FROM servicios
    WHERE alumno_id = $uid
    ORDER BY fecha DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mis servicios - NSN</title>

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
    font-size:14px;
}

.nav-links a:hover {
    color:#F59E0B;
}

/* HEADER */
.header {
    padding:40px;
}

.header h1 {
    font-size:28px;
    font-weight:800;
}

.header p {
    color:#9CA3AF;
    margin-top:5px;
}

/* GRID */
.grid {
    padding:0 40px 40px;
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
    gap:20px;
}

/* CARD */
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
    display:flex;
    justify-content:center;
    align-items:center;
    background:#2A2D31;
    font-size:40px;
}

.card-body {
    padding:18px;
}

.cat {
    font-size:11px;
    color:#F59E0B;
    font-weight:700;
    text-transform:uppercase;
}

.title {
    font-size:16px;
    font-weight:700;
    margin:6px 0;
}

.price {
    color:#F59E0B;
    font-weight:800;
    margin:10px 0;
}

/* BOTONES */
.actions {
    display:flex;
    gap:10px;
    margin-top:10px;
}

.btn-edit {
    background:#F59E0B;
    color:#0B0B0D;
    padding:6px 10px;
    border-radius:7px;
    text-decoration:none;
    font-size:12px;
    font-weight:700;
    flex:1;
    text-align:center;
}

.btn-delete {
    background:#EF444420;
    border:1px solid #EF444440;
    color:#EF4444;
    padding:6px 10px;
    border-radius:7px;
    text-decoration:none;
    font-size:12px;
    font-weight:700;
    flex:1;
    text-align:center;
}

.btn-delete:hover {
    background:#EF4444;
    color:white;
}

.empty {
    padding:60px;
    text-align:center;
    color:#9CA3AF;
}
</style>
</head>

<body>

<nav>
    <div class="nav-logo">⬡ NSN</div>

    <div class="nav-links">
        <a href="servicios.php">← Volver</a>
        <a href="crear_servicio.php">➕ Publicar</a>
        <a href="logout.php">Salir</a>
    </div>
</nav>

<div class="header">
    <h1>📋 Mis servicios</h1>
    <p>Aquí puedes editar o eliminar los servicios que has publicado</p>
</div>

<div class="grid">

<?php if ($servicios->num_rows > 0): ?>

    <?php while ($s = $servicios->fetch_assoc()): ?>

        <div class="card">

            <?php if ($s['imagen']): ?>
                <img src="<?= $s['imagen'] ?>">
            <?php else: ?>
                <div class="card-noimg">🎓</div>
            <?php endif; ?>

            <div class="card-body">

                <div class="cat"><?= $s['categoria'] ?></div>

                <div class="title"><?= $s['titulo'] ?></div>

                <div class="price">
                    $<?= number_format($s['precio'], 2) ?>
                </div>

                <div class="actions">

                    <a class="btn-edit"
                       href="editar_servicio.php?id=<?= $s['id'] ?>">
                        Editar
                    </a>

                    <a class="btn-delete"
                       onclick="return confirm('¿Eliminar este servicio?')"
                       href="mis_servicios.php?eliminar=<?= $s['id'] ?>">
                        Eliminar
                    </a>

                </div>

            </div>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <div class="empty">
        <h2>No tienes servicios publicados</h2>
        <p>Publica uno para empezar a aparecer en la plataforma</p>
    </div>

<?php endif; ?>

</div>

</body>
</html>
