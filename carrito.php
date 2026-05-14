<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

if (isset($_POST['agregar'])) {
    $pid = intval($_POST['producto_id']);
    $cant = intval($_POST['cantidad']);
    if (!isset($_SESSION['carrito'][$pid])) {
        $_SESSION['carrito'][$pid] = 0;
    }
    $_SESSION['carrito'][$pid] += $cant;
    header('Location: index.php');
    exit;
}

if (isset($_POST['eliminar'])) {
    $pid = intval($_POST['producto_id']);
    unset($_SESSION['carrito'][$pid]);
    header('Location: carrito.php');
    exit;
}

if (isset($_POST['vaciar'])) {
    $_SESSION['carrito'] = [];
    header('Location: carrito.php');
    exit;
}

$carrito = $_SESSION['carrito'] ?? [];
$total = 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito — NSN Marketplace</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #0B0B0D; color: #F5F5F5; min-height: 100vh; }
        .navbar { background: #1A1C1F; border-bottom: 1px solid #2A2D31; padding: 16px 30px; display: flex; align-items: center; justify-content: space-between; }
        .navbar-brand { color: #F59E0B; font-size: 22px; font-weight: 700; text-decoration: none; letter-spacing: 1px; }
        .navbar-link { color: #9CA3AF; text-decoration: none; font-size: 14px; transition: color 0.2s; }
        .navbar-link:hover { color: #F59E0B; }
        .container { max-width: 1100px; margin: 0 auto; padding: 30px 20px; }
        .page-title { font-size: 26px; font-weight: 700; color: #F5F5F5; margin-bottom: 6px; }
        .page-subtitle { color: #9CA3AF; font-size: 14px; margin-bottom: 28px; }
        .cart-layout { display: flex; gap: 24px; align-items: flex-start; }
        .cart-items { flex: 1; }
        .cart-summary { width: 340px; flex-shrink: 0; }
        .cart-card { background: #1A1C1F; border: 1px solid #2A2D31; border-radius: 14px; padding: 16px; display: flex; align-items: center; gap: 16px; margin-bottom: 14px; transition: border-color 0.2s; }
        .cart-card:hover { border-color: #F59E0B; }
        .cart-card img { width: 90px; height: 90px; object-fit: cover; border-radius: 10px; border: 1px solid #2A2D31; flex-shrink: 0; }
        .cart-card-info { flex: 1; }
        .cart-card-info h3 { font-size: 16px; font-weight: 600; color: #F5F5F5; margin-bottom: 6px; }
        .cart-card-info .cantidad { font-size: 13px; color: #9CA3AF; margin-bottom: 4px; }
        .cart-card-info .precio-unit { font-size: 13px; color: #9CA3AF; }
        .cart-card-right { text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }
        .subtotal { font-size: 18px; font-weight: 700; color: #F59E0B; }
        .btn-eliminar { background: transparent; border: 1px solid #EF4444; color: #EF4444; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 13px; transition: all 0.2s; }
        .btn-eliminar:hover { background: #EF4444; color: white; }
        .carrito-vacio { background: #1A1C1F; border: 1px solid #2A2D31; border-radius: 14px; text-align: center; padding: 60px 30px; }
        .carrito-vacio .icon { font-size: 56px; margin-bottom: 16px; }
        .carrito-vacio h2 { color: #F5F5F5; margin-bottom: 8px; }
        .carrito-vacio p { color: #9CA3AF; margin-bottom: 24px; font-size: 14px; }
        .btn-ir-tienda { background: #F59E0B; color: #0B0B0D; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .btn-ir-tienda:hover { background: #FFB703; }
        .summary-card { background: #1A1C1F; border: 1px solid #2A2D31; border-radius: 14px; padding: 24px; position: sticky; top: 20px; }
        .summary-card h2 { font-size: 18px; color: #F5F5F5; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid #2A2D31; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px; }
        .summary-row span:first-child { color: #9CA3AF; }
        .summary-row span:last-child { color: #F5F5F5; font-weight: 500; }
        .summary-total { display: flex; justify-content: space-between; margin-top: 16px; padding-top: 16px; border-top: 1px solid #2A2D31; font-size: 18px; font-weight: 700; }
        .summary-total span:last-child { color: #22C55E; }
        .envio-label { color: #F5F5F5; font-size: 14px; font-weight: 600; margin: 20px 0 10px; display: block; }
        .envio-opcion { display: flex; align-items: center; gap: 12px; background: #0B0B0D; border: 1px solid #2A2D31; border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; cursor: pointer; transition: border-color 0.2s; }
        .envio-opcion:hover { border-color: #F59E0B; }
        .envio-opcion input { accent-color: #F59E0B; width: 16px; height: 16px; }
        .envio-texto { flex: 1; color: #F5F5F5; font-size: 13px; }
        .envio-precio { color: #F59E0B; font-weight: 700; font-size: 13px; }
        .btn-confirmar { display: block; text-align: center; background: #F59E0B; color: #0B0B0D; border-radius: 10px; padding: 14px; font-size: 16px; font-weight: 700; text-decoration: none; margin-top: 16px; transition: background 0.2s; }
        .btn-confirmar:hover { background: #FFB703; }
        .btn-vaciar { background: transparent; color: #9CA3AF; border: 1px solid #2A2D31; border-radius: 10px; padding: 11px; width: 100%; font-size: 14px; cursor: pointer; margin-top: 10px; transition: all 0.2s; }
        .btn-vaciar:hover { background: #2A2D31; color: #F5F5F5; }
    </style>
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="index.php">⚡ NSN Marketplace</a>
    <a class="navbar-link" href="index.php">← Seguir comprando</a>
</nav>

<div class="container">
    <h1 class="page-title">🛒 Mi Carrito</h1>
    <p class="page-subtitle">Revisa tus productos antes de confirmar</p>

    <?php if (empty($carrito)): ?>
    <div class="carrito-vacio">
        <div class="icon">🛒</div>
        <h2>Tu carrito está vacío</h2>
        <p>Agrega productos desde la tienda para comenzar</p>
        <a href="index.php" class="btn-ir-tienda">Ver productos</a>
    </div>

    <?php else: ?>
    <div class="cart-layout">
        <div class="cart-items">
            <?php foreach ($carrito as $pid => $cant):
                $r = $conn->query("SELECT * FROM productos WHERE id=" . intval($pid));
                $p = $r->fetch_assoc();
                $sub = $p['precio'] * $cant;
                $total += $sub;
            ?>
            <div class="cart-card">
                <img src="<?= htmlspecialchars($p['imagen']) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>">
                <div class="cart-card-info">
                    <h3><?= htmlspecialchars($p['nombre']) ?></h3>
                    <p class="cantidad">Cantidad: <?= $cant ?></p>
                    <p class="precio-unit">Precio unitario: $<?= number_format($p['precio'], 2) ?></p>
                </div>
                <div class="cart-card-right">
                    <span class="subtotal">$<?= number_format($sub, 2) ?></span>
                    <form method="POST">
                        <input type="hidden" name="producto_id" value="<?= $pid ?>">
                        <button class="btn-eliminar" name="eliminar">🗑 Eliminar</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="cart-summary">
            <div class="summary-card">
                <h2>Resumen de orden</h2>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>$<?= number_format($total, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Envío</span>
                    <span id="costo-envio">$0.00</span>
                </div>
                <div class="summary-total">
                    <span>Total</span>
                    <span id="total-final">$<?= number_format($total, 2) ?></span>
                </div>

                <span class="envio-label">Método de envío:</span>
                <label class="envio-opcion">
                    <input type="radio" name="metodo_envio" value="domicilio" onclick="seleccionarEnvio(50, this)">
                    <span class="envio-texto">🚚 Envío a domicilio<br><small style="color:#9CA3AF">3-5 días hábiles</small></span>
                    <span class="envio-precio">+$50.00</span>
                </label>
                <label class="envio-opcion">
                    <input type="radio" name="metodo_envio" value="recoger" onclick="seleccionarEnvio(0, this)">
                    <span class="envio-texto">🏪 Recoger en tienda<br><small style="color:#9CA3AF">Disponible hoy</small></span>
                    <span class="envio-precio">Gratis</span>
                </label>

                <a href="orden.php" class="btn-confirmar" id="btn-ir-orden">✅ Confirmar orden</a>

                <form method="POST">
                    <button class="btn-vaciar" name="vaciar">🗑 Vaciar carrito</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
    const subtotal = <?= $total ?>;
    let envioSeleccionado = 0;

    function seleccionarEnvio(costo, el) {
        envioSeleccionado = costo;
        document.getElementById('costo-envio').textContent = costo > 0 ? '$' + costo.toFixed(2) : 'Gratis';
        const totalFinal = subtotal + costo;
        document.getElementById('total-final').textContent = '$' + totalFinal.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        // Guardar método en sessionStorage para orden.php
        sessionStorage.setItem('metodo_envio', el.value);
        sessionStorage.setItem('costo_envio', costo);
        sessionStorage.setItem('total_final', totalFinal.toFixed(2));
    }
</script>

</body>
</html>
