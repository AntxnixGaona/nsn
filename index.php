<?php
session_start();
require 'config.php';

$cat = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$busqueda = isset($_GET['q']) ? $_GET['q'] : '';

if ($busqueda) {
    $b = "%$busqueda%";
    $stmt = $conn->prepare("SELECT p.*, u.nombre as vendedor FROM productos p LEFT JOIN usuarios u ON p.vendedor_id = u.id WHERE p.stock > 0 AND (p.nombre LIKE ? OR p.descripcion LIKE ? OR p.categoria LIKE ?");
    $stmt->bind_param("sss", $b, $b, $b);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($cat) {
    $stmt = $conn->prepare("SELECT p.*, u.nombre as vendedor FROM productos p LEFT JOIN usuarios u ON p.vendedor_id = u.id WHERE p.stock > 0 AND p.categoria = ?");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $result = $stmt->get_result();

} else {
    $result = $conn->query("SELECT p.*, u.nombre as vendedor FROM productos p LEFT JOIN usuarios u ON p.vendedor_id = u.id WHERE p.stock > 0");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>NSN Marketplace</title>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', sans-serif; background: #0B0B0D; color: #F5F5F5; }

/* ===== NAV ===== */
nav { background: #1A1C1F; border-bottom: 1px solid #2A2D31; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }
.nav-logo { font-size: 22px; font-weight: 800; color: #F59E0B; }
.nav-links { display: flex; align-items: center; gap: 20px; }
.nav-links a { color: #9CA3AF; text-decoration: none; font-size: 14px; }
.nav-links a:hover { color: #F59E0B; }
.nav-links .btn-nav { background: #F59E0B; color: #0B0B0D; padding: 8px 18px; border-radius: 8px; font-weight: 700; }

/* ===== HERO ===== */
.hero { background: linear-gradient(135deg, #1A1C1F, #0B0B0D); padding: 50px 40px; text-align: center; }
.hero h1 { font-size: 42px; margin-bottom: 10px; }
.hero h1 span { color: #F59E0B; }
.hero p { color: #9CA3AF; margin-bottom: 25px; }

.search-bar { display: flex; gap: 10px; max-width: 500px; margin: 0 auto; }
.search-bar input { flex: 1; background: #1A1C1F; border: 1px solid #2A2D31; color: #F5F5F5; padding: 12px 18px; border-radius: 10px; }
.search-bar button { background: #F59E0B; color: #0B0B0D; border: none; padding: 12px 20px; border-radius: 10px; font-weight: 700; cursor: pointer; }

/* ===== CATEGORÍAS ===== */
.categorias { padding: 25px 40px; display: flex; gap: 10px; flex-wrap: wrap; border-bottom: 1px solid #2A2D31; }
.categorias a { background: #1A1C1F; border: 1px solid #2A2D31; color: #9CA3AF; padding: 8px 18px; border-radius: 20px; text-decoration: none; font-size: 13px; }
.categorias a:hover, .categorias a.active { background: #F59E0B; color: #0B0B0D; border-color: #F59E0B; font-weight: 700; }

/* ===== GRID ===== */
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; padding: 30px 40px; }

.card { background: #1A1C1F; border: 1px solid #2A2D31; border-radius: 14px; overflow: hidden; }
.card img { width: 100%; height: 200px; object-fit: cover; }

.card-body { padding: 15px; }
.card-cat { color: #F59E0B; font-size: 11px; text-transform: uppercase; }
.card-name { font-weight: 700; margin: 5px 0; }
.card-desc { font-size: 12px; color: #9CA3AF; }
.card-price { color: #F59E0B; font-weight: 800; margin-top: 10px; }

.btn-comprar {
    margin-top: 10px;
    width: 100%;
    padding: 10px;
    background: #F59E0B;
    border: none;
    font-weight: 700;
    cursor: pointer;
    border-radius: 8px;
}

</style>
</head>

<body>

<nav>
    <div class="nav-logo">⬡ NSN</div>
    <div class="nav-links">
        <?php if (isset($_SESSION['usuario'])): ?>
            <span style="color:#F59E0B;font-weight:600">👋 <?= $_SESSION['usuario']['nombre'] ?></span>
            <a href="carrito.php">🛒 Carrito</a>
            <a href="servicios.php">🎓 Servicios</a>
            <a href="vender.php">🏪 Mi tienda</a>
            <?php if ($_SESSION['usuario']['rol'] === 'admin'): ?>
                <a href="admin.php">⚙️ Admin</a>
            <?php endif; ?>
            <a href="logout.php">Salir</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php" class="btn-nav">Registro</a>
        <?php endif; ?>
    </div>
</nav>

<div class="hero">
    <h1>Bienvenido a <span>NSN</span></h1>
    <p>Marketplace moderno</p>
</div>

<div class="categorias">
    <a href="index.php" class="<?= !$cat && !$busqueda ? 'active' : '' ?>">Todas</a>

    <!-- 🔥 CAMBIO HECHO AQUÍ -->
    <?php foreach (['Exclusivo','Electrónica','Ropa','Hogar','Juguetes','Alimentos'] as $c): ?>
        <a href="?categoria=<?= $c ?>" class="<?= $cat == $c ? 'active' : '' ?>">
            <?= $c ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="grid">
<?php while ($p = $result->fetch_assoc()): ?>
    <div class="card">

        <?php if ($p['imagen']): ?>
            <img src="<?= $p['imagen'] ?>">
        <?php endif; ?>

        <div class="card-body">
            <div class="card-cat"><?= $p['categoria'] ?></div>
            <div class="card-name"><?= $p['nombre'] ?></div>
            <div class="card-desc"><?= $p['descripcion'] ?></div>
            <div class="card-price">$<?= number_format($p['precio'], 2) ?></div>

            <?php if (isset($_SESSION['usuario'])): ?>
                <form method="POST" action="carrito.php">
                    <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
                    <button class="btn-comprar" name="agregar">🛒 Agregar</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="btn-comprar" style="display:block;text-align:center;text-decoration:none;">
                    Inicia sesión
                </a>
            <?php endif; ?>

        </div>
    </div>
<?php endwhile; ?>
</div>

</body>
</html>
