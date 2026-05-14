<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if (isset($_POST['agregar_producto'])) {
    $nombre = $_POST['nombre'];
    $desc = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $stock = $_POST['stock'];
    $categoria = $_POST['categoria'];
    $tags = $_POST['tags'];
    $imagen = '';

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
        INSERT INTO productos
        (nombre, descripcion, precio, stock, imagen, categoria, tags)
        VALUES
        ('$nombre', '$desc', $precio, $stock, '$imagen', '$categoria', '$tags')
    ");

    header('Location: admin.php');
    exit;
}

if (isset($_GET['eliminar'])) {
    $conn->query("DELETE FROM productos WHERE id=" . $_GET['eliminar']);
    header('Location: admin.php');
    exit;
}

if (isset($_GET['eliminar_servicio'])) {

    $conn->query("
        DELETE FROM servicios
        WHERE id=" . $_GET['eliminar_servicio']
    );

    header('Location: admin.php?tab=servicios');
    exit;
}

if (isset($_GET['confirmar'])) {

    $conn->query("
        UPDATE ordenes
        SET estado='confirmado'
        WHERE id=" . $_GET['confirmar']
    );

    header('Location: admin.php?tab=ordenes');
    exit;
}

if (isset($_GET['cancelar'])) {

    $id = $_GET['cancelar'];

    $items = $conn->query("
        SELECT * FROM orden_items
        WHERE orden_id=$id
    ");

    while ($item = $items->fetch_assoc()) {

        $conn->query("
            UPDATE productos
            SET stock = stock + {$item['cantidad']}
            WHERE id={$item['producto_id']}
        ");
    }

    $conn->query("DELETE FROM orden_items WHERE orden_id=$id");
    $conn->query("DELETE FROM ordenes WHERE id=$id");

    header('Location: admin.php?tab=ordenes');
    exit;
}

$filtro_categoria = isset($_GET['categoria'])
    ? $_GET['categoria']
    : '';

$busqueda = isset($_GET['buscar'])
    ? $_GET['buscar']
    : '';

$sql_productos = "SELECT * FROM productos WHERE 1=1";

if ($filtro_categoria != '') {
    $sql_productos .= " AND categoria='$filtro_categoria'";
}

if ($busqueda != '') {

    $sql_productos .= "
        AND (
            nombre LIKE '%$busqueda%'
            OR id LIKE '%$busqueda%'
        )
    ";
}

$sql_productos .= " ORDER BY categoria ASC, id DESC";

$productos = $conn->query($sql_productos);

$ordenes = $conn->query("
    SELECT o.*, u.nombre as cliente
    FROM ordenes o
    JOIN usuarios u ON o.usuario_id = u.id
    ORDER BY o.fecha DESC
");

$servicios = $conn->query("
    SELECT s.*, u.nombre as alumno
    FROM servicios s
    JOIN usuarios u ON s.alumno_id = u.id
    ORDER BY s.fecha DESC
");

$total_productos = $conn->query("
    SELECT COUNT(*) as c FROM productos
")->fetch_assoc()['c'];

$total_ordenes = $conn->query("
    SELECT COUNT(*) as c FROM ordenes
")->fetch_assoc()['c'];

$total_usuarios = $conn->query("
    SELECT COUNT(*) as c FROM usuarios
")->fetch_assoc()['c'];

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'productos';
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN Admin</title>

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
    display:flex;
    min-height:100vh;
}

.sidebar{
    width:240px;
    background:#1A1C1F;
    position:fixed;
    height:100vh;
    padding:30px 20px;
    border-right:1px solid #2A2D31;
    display:flex;
    flex-direction:column;
    gap:8px;
}

.sidebar .logo{
    font-size:22px;
    font-weight:800;
    color:#F59E0B;
    margin-bottom:30px;
    letter-spacing:2px;
}

.sidebar a{
    display:flex;
    align-items:center;
    gap:10px;
    color:#9CA3AF;
    text-decoration:none;
    padding:12px 15px;
    border-radius:10px;
    font-size:14px;
    font-weight:500;
    transition:all .2s;
}

.sidebar a:hover{
    background:#F59E0B20;
    color:#F59E0B;
}

.sidebar a.active{
    background:#F59E0B;
    color:#0B0B0D;
    font-weight:700;
}

.main{
    margin-left:240px;
    padding:30px;
    flex:1;
}

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:30px;
}

.topbar h1{
    font-size:24px;
    font-weight:700;
}

.topbar span{
    color:#9CA3AF;
    font-size:14px;
}

.topbar span b{
    color:#F59E0B;
}

.stats{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:20px;
    margin-bottom:30px;
}

.stat{
    background:#1A1C1F;
    border-radius:14px;
    padding:22px 25px;
    border:1px solid #2A2D31;
    border-left:4px solid #F59E0B;
}

.stat .num{
    font-size:32px;
    font-weight:800;
    color:#F59E0B;
}

.stat .label{
    color:#9CA3AF;
    font-size:13px;
    margin-top:4px;
}

.card{
    background:#1A1C1F;
    border-radius:14px;
    padding:25px;
    margin-bottom:25px;
    border:1px solid #2A2D31;
}

.card h2{
    font-size:16px;
    font-weight:700;
    margin-bottom:20px;
    padding-bottom:12px;
    border-bottom:1px solid #2A2D31;
}

.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
}

.form-group{
    display:flex;
    flex-direction:column;
    gap:6px;
}

.form-group label{
    font-size:12px;
    color:#9CA3AF;
    font-weight:600;
    text-transform:uppercase;
}

.form-group input,
.form-group textarea,
.form-group select{
    background:#0B0B0D;
    border:1px solid #2A2D31;
    color:#F5F5F5;
    padding:10px 14px;
    border-radius:8px;
    font-size:14px;
    outline:none;
}

.form-group textarea{
    height:80px;
    resize:vertical;
}

.form-hint{
    font-size:11px;
    color:#9CA3AF;
}

.form-hint span{
    color:#F59E0B;
}

.btn-primary{
    margin-top:15px;
    background:#F59E0B;
    color:#0B0B0D;
    border:none;
    padding:12px 25px;
    border-radius:10px;
    font-size:14px;
    font-weight:700;
    cursor:pointer;
}

.btn-primary:hover{
    background:#FFB703;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    background:#0B0B0D;
    color:#9CA3AF;
    padding:12px 15px;
    text-align:left;
    font-size:12px;
    text-transform:uppercase;
}

td{
    padding:14px 15px;
    border-bottom:1px solid #2A2D31;
    font-size:14px;
}

.badge{
    padding:4px 10px;
    border-radius:20px;
    font-size:11px;
    font-weight:600;
    background:#F59E0B20;
    color:#F59E0B;
}

</style>
</head>

<body>

<div class="sidebar">

    <div class="logo">⬡ NSN</div>

    <a href="index.php">🛍️ Ver tienda</a>

    <a href="admin.php?tab=productos"
       class="<?= $tab == 'productos' ? 'active' : '' ?>">
       📦 Productos
    </a>

    <a href="admin.php?tab=servicios"
       class="<?= $tab == 'servicios' ? 'active' : '' ?>">
       🎓 Servicios
    </a>

    <a href="admin.php?tab=ordenes"
       class="<?= $tab == 'ordenes' ? 'active' : '' ?>">
       🧾 Órdenes
    </a>

    <a href="logout.php">🚪 Salir</a>

</div>

<div class="main">

<div class="topbar">

    <h1>Panel de Administración</h1>

    <span>
        Bienvenido,
        <b><?= $_SESSION['usuario']['nombre'] ?></b>
    </span>

</div>

<div class="stats">

    <div class="stat">
        <div class="num"><?= $total_productos ?></div>
        <div class="label">Productos activos</div>
    </div>

    <div class="stat">
        <div class="num"><?= $total_ordenes ?></div>
        <div class="label">Órdenes totales</div>
    </div>

    <div class="stat">
        <div class="num"><?= $total_usuarios ?></div>
        <div class="label">Usuarios registrados</div>
    </div>

</div>

<?php if ($tab == 'productos'): ?>

<div class="card">

    <h2>➕ Agregar Producto</h2>

    <form method="POST" enctype="multipart/form-data">

        <div class="form-grid">

            <div class="form-group">
                <label>Nombre</label>
                <input type="text" name="nombre" required>
            </div>

            <div class="form-group">

                <label>Categoría</label>

                <select name="categoria">
                    <option>General</option>
                    <option>Exclusivo</option>
                    <option>Electrónica</option>
                    <option>Ropa</option>
                    <option>Hogar</option>
                    <option>Juguetes</option>
                    <option>Alimentos</option>
                </select>

            </div>

            <div class="form-group">
                <label>Precio</label>
                <input type="number" name="precio" step="0.01" required>
            </div>

            <div class="form-group">
                <label>Stock</label>
                <input type="number" name="stock" required>
            </div>

            <div class="form-group" style="grid-column:span 2">
                <label>Descripción</label>
                <textarea name="descripcion"></textarea>
            </div>

            <div class="form-group" style="grid-column:span 2">

                <label>Tags</label>

                <input
                    type="text"
                    name="tags"
                    placeholder="camisa, premium, exclusivo"
                >

            </div>

            <div class="form-group" style="grid-column:span 2">

                <label>Imagen</label>

                <input
                    type="file"
                    name="imagen"
                    accept="image/*"
                >

            </div>

        </div>

        <button
            type="submit"
            name="agregar_producto"
            class="btn-primary"
        >
            Agregar producto
        </button>

    </form>

</div>

<div class="card">

<h2>📦 Productos</h2>

<form method="GET" style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">

    <input type="hidden" name="tab" value="productos">

    <input
        type="text"
        name="buscar"
        placeholder="Buscar"
        value="<?= $busqueda ?>"
        style="
            background:#0B0B0D;
            border:1px solid #2A2D31;
            color:#F5F5F5;
            padding:10px 14px;
            border-radius:8px;
        "
    >

    <select
        name="categoria"
        style="
            background:#0B0B0D;
            border:1px solid #2A2D31;
            color:#F5F5F5;
            padding:10px 14px;
            border-radius:8px;
        "
    >

        <option value="">Todas las categorías</option>

        <option value="Exclusivo">Exclusivo</option>
        <option value="Electrónica">Electrónica</option>
        <option value="Ropa">Ropa</option>
        <option value="Hogar">Hogar</option>
        <option value="Juguetes">Juguetes</option>
        <option value="Alimentos">Alimentos</option>

    </select>

    <button
        type="submit"
        class="btn-primary"
        style="margin-top:0;"
    >
        Buscar
    </button>

</form>

</div>

<?php endif; ?>

</div>

</body>
</html>
