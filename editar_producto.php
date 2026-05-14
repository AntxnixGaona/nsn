<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'];
$producto = $conn->query("SELECT * FROM productos WHERE id=$id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'];
    $desc = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $stock = $_POST['stock'];
    $categoria = $_POST['categoria'];
    $tags = $_POST['tags'];
    $imagen = $producto['imagen'];

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
        $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['imagen']['tmp_name'], "/var/www/html/uploads/$filename");
        $imagen = "uploads/$filename";
    }

    $conn->query("UPDATE productos SET nombre='$nombre', descripcion='$desc', precio=$precio, stock=$stock, categoria='$categoria', tags='$tags', imagen='$imagen' WHERE id=$id");
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Editar Producto</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', sans-serif; background: #0B0B0D; color: #F5F5F5; display: flex; min-height: 100vh; }
.sidebar { width: 240px; background: #1A1C1F; position: fixed; height: 100vh; padding: 30px 20px; border-right: 1px solid #2A2D31; display: flex; flex-direction: column; gap: 8px; }
.sidebar .logo { font-size: 22px; font-weight: 800; color: #F59E0B; margin-bottom: 30px; letter-spacing: 2px; }
.sidebar a { display: flex; align-items: center; gap: 10px; color: #9CA3AF; text-decoration: none; padding: 12px 15px; border-radius: 10px; font-size: 14px; font-weight: 500; transition: all 0.2s; }
.sidebar a:hover { background: #F59E0B20; color: #F59E0B; }
.sidebar a.active { background: #F59E0B; color: #0B0B0D; font-weight: 700; }
.main { margin-left: 240px; padding: 30px; flex: 1; max-width: 800px; }
.topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
.topbar h1 { font-size: 24px; font-weight: 700; }
.card { background: #1A1C1F; border-radius: 14px; padding: 25px; border: 1px solid #2A2D31; }
.card h2 { font-size: 16px; font-weight: 700; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #2A2D31; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group label { font-size: 12px; color: #9CA3AF; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.form-group input, .form-group textarea, .form-group select { background: #0B0B0D; border: 1px solid #2A2D31; color: #F5F5F5; padding: 10px 14px; border-radius: 8px; font-size: 14px; outline: none; transition: border 0.2s; }
.form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: #F59E0B; }
.form-group textarea { height: 80px; resize: vertical; }
.form-group select option { background: #1A1C1F; }
.form-hint { font-size: 11px; color: #9CA3AF; margin-top: 4px; }
.form-hint span { color: #F59E0B; }
.preview-img { width: 100px; border-radius: 10px; margin-bottom: 8px; display: block; }
.btn-primary { margin-top: 15px; background: #F59E0B; color: #0B0B0D; border: none; padding: 12px 25px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; transition: background 0.2s; }
.btn-primary:hover { background: #FFB703; }
.btn-back { color: #9CA3AF; text-decoration: none; font-size: 14px; display: flex; align-items: center; gap: 5px; }
.btn-back:hover { color: #F59E0B; }
</style>
</head>
<body>

<div class="sidebar">
    <div class="logo">⬡ NSN</div>
    <a href="index.php">🛍️ Ver tienda</a>
    <a href="admin.php" class="active">📦 Productos</a>
    <a href="logout.php">🚪 Salir</a>
</div>

<div class="main">
    <div class="topbar">
        <h1>✏️ Editar Producto</h1>
        <a href="admin.php" class="btn-back">← Volver al admin</a>
    </div>

    <div class="card">
        <h2>Información del producto</h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="nombre" value="<?= $producto['nombre'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Categoría</label>
                    <select name="categoria">
                        <?php foreach (['General','Deportes','Electrónica','Ropa','Hogar','Juguetes','Alimentos'] as $cat): ?>
                            <option value="<?= $cat ?>" <?= $producto['categoria'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Precio</label>
                    <input type="number" name="precio" value="<?= $producto['precio'] ?>" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" value="<?= $producto['stock'] ?>" required>
                </div>
                <div class="form-group" style="grid-column: span 2">
                    <label>Descripción</label>
                    <textarea name="descripcion"><?= $producto['descripcion'] ?></textarea>
                </div>
                <div class="form-group" style="grid-column: span 2">
                    <label>Tags de búsqueda</label>
                    <input type="text" name="tags" value="<?= $producto['tags'] ?>" placeholder="camisa, camiseta, playera, ropa deportiva">
                    <div class="form-hint">Separa con comas. Ej: <span>camisa, camiseta, playera</span></div>
                </div>
                <div class="form-group" style="grid-column: span 2">
                    <label>Imagen</label>
                    <?php if ($producto['imagen']): ?>
                        <img src="<?= $producto['imagen'] ?>" class="preview-img">
                    <?php endif; ?>
                    <input type="file" name="imagen" accept="image/*">
                </div>
            </div>
            <button type="submit" class="btn-primary">💾 Guardar cambios</button>
        </form>
    </div>
</div>
</body>
</html>
