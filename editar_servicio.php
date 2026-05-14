<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

$id = intval($_GET['id'] ?? 0);
$uid = $_SESSION['usuario']['id'];

$servicio = $conn->query("
    SELECT * FROM servicios
    WHERE id=$id
")->fetch_assoc();

if (!$servicio) {
    header('Location: crear_servicio.php');
    exit;
}

if (
    $_SESSION['usuario']['rol'] !== 'admin'
    && $servicio['alumno_id'] != $uid
) {
    header('Location: crear_servicio.php');
    exit;
}

$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $categoria = $_POST['categoria'];

    $imagen = $servicio['imagen'];

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {

        $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);

        $filename = uniqid() . '.' . $ext;

        move_uploaded_file(
            $_FILES['imagen']['tmp_name'],
            "/var/www/html/uploads/$filename"
        );

        $imagen = "uploads/$filename";
    }

    $conn->query("
        UPDATE servicios
        SET
            titulo='$titulo',
            descripcion='$descripcion',
            precio=$precio,
            categoria='$categoria',
            imagen='$imagen'
        WHERE id=$id
    ");

    $exito = true;

    $servicio = $conn->query("
        SELECT * FROM servicios
        WHERE id=$id
    ")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN - Editar Servicio</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Segoe UI',sans-serif;
    background:#0B0B0D;
    color:#F5F5F5;
    min-height:100vh;
}

/* NAVBAR */

nav{
    background:#111214cc;
    backdrop-filter:blur(10px);
    border-bottom:1px solid #2A2D31;
    padding:16px 40px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    position:sticky;
    top:0;
    z-index:999;
}

.nav-logo{
    font-size:24px;
    font-weight:800;
    color:#F59E0B;
    letter-spacing:2px;
}

.nav-links{
    display:flex;
    gap:22px;
    align-items:center;
}

.nav-links a{
    color:#9CA3AF;
    text-decoration:none;
    font-size:14px;
    transition:.2s;
}

.nav-links a:hover{
    color:#F59E0B;
}

/* MAIN */

.main{
    max-width:1100px;
    margin:auto;
    padding:40px 20px;
}

.topbar{
    margin-bottom:30px;
}

.topbar h1{
    font-size:34px;
    font-weight:800;
    margin-bottom:8px;
}

.topbar p{
    color:#9CA3AF;
    font-size:15px;
}

/* ALERT */

.alert{
    background:#22C55E15;
    border:1px solid #22C55E50;
    color:#22C55E;
    padding:14px 18px;
    border-radius:12px;
    margin-bottom:25px;
    font-size:14px;
}

/* CARD */

.card{
    background:#1A1C1F;
    border:1px solid #2A2D31;
    border-radius:22px;
    overflow:hidden;
    box-shadow:0 10px 40px rgba(0,0,0,.25);
}

/* HEADER */

.card-header{
    padding:28px;
    border-bottom:1px solid #2A2D31;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
}

.header-left h2{
    font-size:22px;
    font-weight:800;
    margin-bottom:6px;
}

.header-left span{
    color:#9CA3AF;
    font-size:13px;
}

.price-badge{
    background:#F59E0B15;
    border:1px solid #F59E0B40;
    color:#F59E0B;
    padding:12px 18px;
    border-radius:14px;
    font-size:18px;
    font-weight:800;
}

/* CONTENT */

.content{
    display:grid;
    grid-template-columns:320px 1fr;
}

.preview-side{
    border-right:1px solid #2A2D31;
    padding:30px;
    background:#151618;
}

.preview-box{
    width:100%;
    height:280px;
    border-radius:18px;
    overflow:hidden;
    background:#0B0B0D;
    border:1px solid #2A2D31;
}

.preview-box img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.no-image{
    width:100%;
    height:100%;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#6B7280;
    font-size:14px;
}

.preview-info{
    margin-top:20px;
}

.preview-info h3{
    font-size:18px;
    margin-bottom:8px;
}

.badge{
    display:inline-block;
    padding:5px 12px;
    border-radius:20px;
    background:#F59E0B20;
    color:#F59E0B;
    font-size:12px;
    font-weight:700;
    margin-bottom:15px;
}

.preview-info p{
    color:#9CA3AF;
    font-size:14px;
    line-height:1.6;
}

/* FORM */

.form-side{
    padding:30px;
}

.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.form-group{
    display:flex;
    flex-direction:column;
    gap:8px;
}

.form-group.full{
    grid-column:span 2;
}

.form-group label{
    color:#9CA3AF;
    font-size:12px;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:.5px;
}

.form-group input,
.form-group textarea,
.form-group select{
    background:#0B0B0D;
    border:1px solid #2A2D31;
    color:#F5F5F5;
    padding:13px 15px;
    border-radius:12px;
    outline:none;
    font-size:14px;
    transition:.2s;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus{
    border-color:#F59E0B;
    box-shadow:0 0 0 3px #F59E0B15;
}

.form-group textarea{
    min-height:140px;
    resize:vertical;
}

.form-group select option{
    background:#1A1C1F;
}

/* BUTTONS */

.actions{
    display:flex;
    gap:15px;
    margin-top:28px;
}

.btn-primary{
    background:#F59E0B;
    color:#0B0B0D;
    border:none;
    padding:14px 22px;
    border-radius:12px;
    font-size:14px;
    font-weight:800;
    cursor:pointer;
    transition:.2s;
}

.btn-primary:hover{
    background:#FFB703;
    transform:translateY(-1px);
}

.btn-secondary{
    background:#23262A;
    color:#9CA3AF;
    border:1px solid #2A2D31;
    padding:14px 22px;
    border-radius:12px;
    font-size:14px;
    font-weight:700;
    text-decoration:none;
    transition:.2s;
}

.btn-secondary:hover{
    border-color:#F59E0B;
    color:#F59E0B;
}

/* RESPONSIVE */

@media(max-width:900px){

    .content{
        grid-template-columns:1fr;
    }

    .preview-side{
        border-right:none;
        border-bottom:1px solid #2A2D31;
    }

    .form-grid{
        grid-template-columns:1fr;
    }

    .form-group.full{
        grid-column:span 1;
    }

    .card-header{
        flex-direction:column;
        align-items:flex-start;
    }

}

</style>
</head>

<body>

<nav>

    <div class="nav-logo">
        ⬡ NSN
    </div>

    <div class="nav-links">
        <a href="index.php">🏠 Inicio</a>
        <a href="servicios.php">🎓 Servicios</a>
        <a href="crear_servicio.php">📋 Mis servicios</a>
        <a href="logout.php">🚪 Salir</a>
    </div>

</nav>

<div class="main">

    <div class="topbar">
        <h1>✏️ Editar servicio</h1>
        <p>
            Actualiza la información de tu servicio publicado
        </p>
    </div>

    <?php if($exito): ?>

        <div class="alert">
            ✅ Servicio actualizado correctamente
        </div>

    <?php endif; ?>

    <div class="card">

        <div class="card-header">

            <div class="header-left">
                <h2><?= htmlspecialchars($servicio['titulo']) ?></h2>

                <span>
                    ID del servicio #<?= $servicio['id'] ?>
                </span>
            </div>

            <div class="price-badge">
                $<?= number_format($servicio['precio'],2) ?>
            </div>

        </div>

        <div class="content">

            <div class="preview-side">

                <div class="preview-box">

                    <?php if($servicio['imagen']): ?>

                        <img src="<?= $servicio['imagen'] ?>">

                    <?php else: ?>

                        <div class="no-image">
                            Sin imagen
                        </div>

                    <?php endif; ?>

                </div>

                <div class="preview-info">

                    <div class="badge">
                        <?= $servicio['categoria'] ?>
                    </div>

                    <h3>
                        <?= htmlspecialchars($servicio['titulo']) ?>
                    </h3>

                    <p>
                        <?= nl2br(htmlspecialchars($servicio['descripcion'])) ?>
                    </p>

                </div>

            </div>

            <div class="form-side">

                <form method="POST" enctype="multipart/form-data">

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Título del servicio</label>

                            <input
                                type="text"
                                name="titulo"
                                value="<?= htmlspecialchars($servicio['titulo']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Categoría</label>

                            <select name="categoria">

                                <option <?= $servicio['categoria']=='Asesoría académica'?'selected':'' ?>>
                                    Asesoría académica
                                </option>

                                <option <?= $servicio['categoria']=='Clases particulares'?'selected':'' ?>>
                                    Clases particulares
                                </option>

                                <option <?= $servicio['categoria']=='Diseño'?'selected':'' ?>>
                                    Diseño
                                </option>

                                <option <?= $servicio['categoria']=='Programación'?'selected':'' ?>>
                                    Programación
                                </option>

                                <option <?= $servicio['categoria']=='Idiomas'?'selected':'' ?>>
                                    Idiomas
                                </option>

                                <option <?= $servicio['categoria']=='Música'?'selected':'' ?>>
                                    Música
                                </option>

                                <option <?= $servicio['categoria']=='Otro'?'selected':'' ?>>
                                    Otro
                                </option>

                            </select>
                        </div>

                        <div class="form-group">
                            <label>Precio ($)</label>

                            <input
                                type="number"
                                step="0.01"
                                name="precio"
                                value="<?= $servicio['precio'] ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Cambiar imagen</label>

                            <input
                                type="file"
                                name="imagen"
                                accept="image/*"
                            >
                        </div>

                        <div class="form-group full">
                            <label>Descripción</label>

                            <textarea
                                name="descripcion"
                            ><?= htmlspecialchars($servicio['descripcion']) ?></textarea>
                        </div>

                    </div>

                    <div class="actions">

                        <button
                            type="submit"
                            class="btn-primary"
                        >
                            Guardar cambios
                        </button>

                        <a
                            href="crear_servicio.php"
                            class="btn-secondary"
                        >
                            Volver
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

</body>
</html>
