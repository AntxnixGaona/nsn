<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

$uid = $_SESSION['usuario']['id'];
$rol = $_SESSION['usuario']['rol'];

// Agregar producto
if (isset($_POST['agregar_producto'])) {
    $nombre = $_POST['nombre'];
    $desc = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $stock = $_POST['stock'];
    $categoria = $_POST['categoria'];
    $imagen = '';

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
        $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['imagen']['tmp_name'], "/var/www/html/uploads/$filename");
        $imagen = "uploads/$filename";
    }

    $conn->query("INSERT INTO productos (nombre, descripcion, precio, stock, imagen, categoria, vendedor_id, tipo) VALUES ('$nombre', '$desc', $precio, $stock, '$imagen', '$categoria', $uid, 'usuario')");
    header('Location: vender.php');
    exit;
}

// Agregar servicio (solo alumnos)
if (isset($_POST['agregar_servicio']) && $rol === 'alumno') {
    $titulo = $_POST['titulo'];
    $desc = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $categoria = $_POST['categoria'];
    $imagen = '';

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
        $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['imagen']['tmp_name'], "/var/www/html/uploads/$filename");
        $imagen = "uploads/$filename";
    }

    $conn->query("INSERT INTO servicios (alumno_id, titulo, descripcion, precio, imagen, categoria) VALUES ($uid, '$titulo', '$desc', $precio, '$imagen', '$categoria')");
    header('Location: vender.php');
    exit;
}

// Eliminar producto propio
if (isset($_GET['eliminar_producto'])) {
    $id = $_GET['eliminar_producto'];
    $conn->query("DELETE FROM productos WHERE id=$id AND vendedor_id=$uid");
    header('Location: vender.php');
    exit;
}

// Eliminar servicio propio
if (isset($_GET['eliminar_servicio'])) {
    $id = $_GET['eliminar_servicio'];
    $conn->query("DELETE FROM servicios WHERE id=$id AND alumno_id=$uid");
    header('Location: vender.php');
    exit;
}

$mis_productos = $conn->query("SELECT * FROM productos WHERE vendedor_id=$uid");
$mis_servicios = $rol === 'alumno' ? $conn->query("SELECT * FROM servicios WHERE alumno_id=$uid") : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN - Mi tienda</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', sans-serif; background: #0B0B0D; color: #F5F5F5; }
nav { background: #1A1C1F; border-bottom: 1px solid #2A2D31; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
.nav-logo { font-size: 22px; font-weight: 800; color: #F59E0B; letter-spacing: 2px; }
.nav-links { display: flex; gap: 20px; }
.nav-links a { color: #9CA3AF; text-decoration: none; font-size: 14px; }
.nav-links a:hover { color: #F59E0B; }
.main { max-width: 1000px; margin: 0 auto; padding: 40px 20px; }
.topbar { margin-bottom: 30px; }
.topbar h1 { font-size: 26px; font-weight: 800; }
.topbar p { color: #9CA3AF; font-size: 14px; margin-top: 5px; }
.tabs { display: flex; gap: 10px; margin-bottom: 30px; }
.tab { padding: 10px 20px; border-radius: 8px; border: 1px solid #2A2D31; color: #9CA3AF; cursor: pointer; font-size: 14px; font-weight: 600; background: #1A1C1F; text-decoration: none; }
.tab.active, .tab:hover { background: #F59E0B; color: #0B0B0D; border-color: #F59E0B; }
.card { background: #1A1C1F; border-radius: 14px; padding: 25px; margin-bottom: 25px; border: 1px solid #2A2D31; }
.card h2 { font-size: 16px; font-weight: 700; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #2A2D31; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group label { font-size: 12px; color: #9CA3AF; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.form-group input, .form-group textarea, .form-group select { background: #0B0B0D; border: 1px solid #2A2D31; color: #F5F5F5; padding: 10px 14px; border-radius: 8px; font-size: 14px; outline: none; transition: border 0.2s; }
.form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: #F59E0B; }
.form-group textarea { height: 80px; resize: vertical; }
.form-group select option { background: #1A1C1F; }
.btn-primary { margin-top: 15px; background: #F59E0B; color: #0B0B0D; border: none; padding: 12px 25px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; }
.btn-primary:hover { background: #FFB703; }
table { width: 100%; border-collapse: collapse; }
th { background: #0B0B0D; color: #9CA3AF; padding: 12px 15px; text-align: left; font-size: 12px; text-transform: uppercase; }
td { padding: 14px 15px; border-bottom: 1px solid #2A2D31; font-size: 14px; vertical-align: middle; }
.badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; background: #F59E0B20; color: #F59E0B; }
.btn-delete { background: #EF444420; color: #EF4444; padding: 6px 12px; border-radius: 7px; text-decoration: none; font-size: 12px; font-weight: 700; border: 1px solid #EF444440; }
.btn-delete:hover { background: #EF4444; color: white; }
.rol-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
.rol-alumno { background: #3b82f620; color: #3b82f6; }
.rol-cliente { background: #F59E0B20; color: #F59E0B; }
</style>
</head>
<body>

<nav>
    <div class="nav-logo">⬡ NSN</div>
    <div class="nav-links">
        <a href="index.php">🛍️ Tienda</a>
        <a href="carrito.php">🛒 Carrito</a>
        <a href="logout.php">Salir</a>
    </div>
</nav>

<div class="main">
    <div class="topbar">
        <h1>Mi tienda</h1>
        <p>Hola <b style="color:#F59E0B"><?= $_SESSION['usuario']['nombre'] ?></b> — 
        <span class="rol-badge <?= $rol === 'alumno' ? 'rol-alumno' : 'rol-cliente' ?>"><?= $rol ?></span></p>
    </div>

    <div class="card">
        <h2>➕ Publicar producto</h2>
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
                        <option>Deportes</option>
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
                <div class="form-group" style="grid-column: span 2">
                    <label>Descripción</label>
                    <textarea name="descripcion"></textarea>
                </div>
                <div class="form-group" style="grid-column: span 2">
                    <label>Imagen</label>
                    <input type="file" name="imagen" accept="image/*">
                </div>
            </div>
            <button type="submit" name="agregar_producto" class="btn-primary">Publicar producto</button>
        </form>
    </div>

    <?php if ($rol === 'alumno'): ?>
    <div class="card">
        <h2>🎓 Publicar servicio (alumnos)</h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label>Título del servicio</label>
                    <input type="text" name="titulo" placeholder="Ej: Asesoría de Cálculo" required>
                </div>
                <div class="form-group">
                    <label>Categoría</label>
                    <select name="categoria">
                        <option>Asesoría académica</option>
                        <option>Clases particulares</option>
                        <option>Diseño</option>
                        <option>Programación</option>
                        <option>Idiomas</option>
                        <option>Otro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Precio por sesión</label>
                    <input type="number" name="precio" step="0.01" required>
                </div>
                <div class="form-group" style="grid-column: span 1">
                    <label>Imagen</label>
                    <input type="file" name="imagen" accept="image/*">
                </div>
                <div class="form-group" style="grid-column: span 2">
                    <label>Descripción</label>
                    <textarea name="descripcion" placeholder="Describe tu servicio, horarios, modalidad..."></textarea>
                </div>
            </div>
            <button type="submit" name="agregar_servicio" class="btn-primary">Publicar servicio</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2>📦 Mis productos</h2>
        <table>
            <tr><th>Imagen</th><th>Nombre</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Acción</th></tr>
            <?php while ($p = $mis_productos->fetch_assoc()): ?>
            <tr>
                <td><?php if ($p['imagen']): ?><img src="<?= $p['imagen'] ?>" width="50" style="border-radius:8px;object-fit:cover;height:50px"><?php else: ?>—<?php endif; ?></td>
                <td style="font-weight:600"><?= $p['nombre'] ?></td>
                <td><span class="badge"><?= $p['categoria'] ?></span></td>
                <td style="color:#F59E0B;font-weight:700">$<?= number_format($p['precio'], 2) ?></td>
                <td><?= $p['stock'] ?></td>
                <td><a href="vender.php?eliminar_producto=<?= $p['id'] ?>" class="btn-delete" onclick="return confirm('¿Eliminar?')">Eliminar</a></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <?php if ($rol === 'alumno' && $mis_servicios): ?>
    <div class="card">
        <h2>🎓 Mis servicios</h2>
        <table>
            <tr><th>Imagen</th><th>Título</th><th>Categoría</th><th>Precio</th><th>Acción</th></tr>
            <?php while ($s = $mis_servicios->fetch_assoc()): ?>
            <tr>
                <td><?php if ($s['imagen']): ?><img src="<?= $s['imagen'] ?>" width="50" style="border-radius:8px;object-fit:cover;height:50px"><?php else: ?>—<?php endif; ?></td>
                <td style="font-weight:600"><?= $s['titulo'] ?></td>
                <td><span class="badge"><?= $s['categoria'] ?></span></td>
                <td style="color:#F59E0B;font-weight:700">$<?= number_format($s['precio'], 2) ?></td>
                <td><a href="vender.php?eliminar_servicio=<?= $s['id'] ?>" class="btn-delete" onclick="return confirm('¿Eliminar?')">Eliminar</a></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
