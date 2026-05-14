<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['carrito'])) {
    header('Location: carrito.php');
    exit;
}

// Procesar pago
if (isset($_POST['pagar'])) {
    $metodo = $_POST['metodo_envio'];
    $total = floatval($_POST['total_final']);
    $uid = $_SESSION['usuario']['id'];

    $conn->query("INSERT INTO ordenes (usuario_id, total, estado, metodo_envio, fecha) VALUES ($uid, $total, 'pendiente', '$metodo', NOW())");
    $oid = $conn->insert_id;

    foreach ($_SESSION['carrito'] as $pid => $cant) {
        $pid = intval($pid);
        $cant = intval($cant);
        $r = $conn->query("SELECT precio FROM productos WHERE id=$pid");
        $p = $r->fetch_assoc();
        $precio = $p['precio'];
        $conn->query("INSERT INTO orden_items (orden_id, producto_id, cantidad, precio) VALUES ($oid, $pid, $cant, $precio)");
        $conn->query("UPDATE productos SET stock = stock - $cant WHERE id=$pid");
    }

    $_SESSION['carrito'] = [];
    $_SESSION['orden_exitosa'] = $oid;
    header('Location: confirmacion.php');
    exit;
}

// Calcular total
$carrito = $_SESSION['carrito'];
$subtotal = 0;
foreach ($carrito as $pid => $cant) {
    $r = $conn->query("SELECT precio FROM productos WHERE id=" . intval($pid));
    $p = $r->fetch_assoc();
    $subtotal += $p['precio'] * $cant;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago — NSN Marketplace</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #0B0B0D; color: #F5F5F5; min-height: 100vh; }
        .navbar { background: #1A1C1F; border-bottom: 1px solid #2A2D31; padding: 16px 30px; display: flex; align-items: center; justify-content: space-between; }
        .navbar-brand { color: #F59E0B; font-size: 22px; font-weight: 700; text-decoration: none; }
        .navbar-link { color: #9CA3AF; text-decoration: none; font-size: 14px; }
        .navbar-link:hover { color: #F59E0B; }
        .container { max-width: 900px; margin: 0 auto; padding: 30px 20px; }
        .page-title { font-size: 26px; font-weight: 700; margin-bottom: 6px; }
        .page-subtitle { color: #9CA3AF; font-size: 14px; margin-bottom: 28px; }
        .layout { display: flex; gap: 24px; align-items: flex-start; }
        .pago-form { flex: 1; }
        .resumen-lado { width: 300px; flex-shrink: 0; }

        .card { background: #1A1C1F; border: 1px solid #2A2D31; border-radius: 14px; padding: 24px; margin-bottom: 20px; }
        .card h3 { font-size: 16px; color: #F59E0B; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #2A2D31; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; color: #9CA3AF; margin-bottom: 6px; }
        .form-group input, .form-group select {
            width: 100%;
            background: #0B0B0D;
            border: 1px solid #2A2D31;
            border-radius: 8px;
            padding: 12px 14px;
            color: #F5F5F5;
            font-size: 15px;
            transition: border-color 0.2s;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #F59E0B;
        }
        .form-row { display: flex; gap: 12px; }
        .form-row .form-group { flex: 1; }

        /* TARJETA VISUAL */
        .tarjeta-visual {
            background: linear-gradient(135deg, #1A1C1F, #2A2D31);
            border: 1px solid #F59E0B;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
            position: relative;
            height: 180px;
            overflow: hidden;
        }
        .tarjeta-visual::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 160px; height: 160px;
            background: rgba(245,158,11,0.08);
            border-radius: 50%;
        }
        .tarjeta-chip { width: 40px; height: 30px; background: #F59E0B; border-radius: 6px; margin-bottom: 20px; }
        .tarjeta-numero { font-size: 18px; letter-spacing: 3px; color: #F5F5F5; margin-bottom: 16px; font-family: monospace; }
        .tarjeta-footer { display: flex; justify-content: space-between; }
        .tarjeta-footer span { font-size: 11px; color: #9CA3AF; display: block; margin-bottom: 2px; }
        .tarjeta-footer strong { font-size: 13px; color: #F5F5F5; }

        /* TIPOS DE TARJETA */
        .tipo-tarjeta { display: flex; gap: 10px; margin-bottom: 18px; }
        .tipo-btn {
            flex: 1;
            background: #0B0B0D;
            border: 1px solid #2A2D31;
            border-radius: 8px;
            padding: 10px;
            cursor: pointer;
            text-align: center;
            color: #9CA3AF;
            font-size: 13px;
            transition: all 0.2s;
        }
        .tipo-btn.activo { border-color: #F59E0B; color: #F59E0B; background: rgba(245,158,11,0.08); }

        /* ENVÍO */
        .envio-opcion { display: flex; align-items: center; gap: 12px; background: #0B0B0D; border: 1px solid #2A2D31; border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; cursor: pointer; transition: border-color 0.2s; }
        .envio-opcion:hover { border-color: #F59E0B; }
        .envio-opcion input { accent-color: #F59E0B; width: 16px; height: 16px; }
        .envio-texto { flex: 1; color: #F5F5F5; font-size: 13px; }
        .envio-precio { color: #F59E0B; font-weight: 700; font-size: 13px; }

        /* RESUMEN */
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .summary-row span:first-child { color: #9CA3AF; }
        .summary-total { display: flex; justify-content: space-between; margin-top: 14px; padding-top: 14px; border-top: 1px solid #2A2D31; font-size: 18px; font-weight: 700; }
        .summary-total span:last-child { color: #22C55E; }

        .btn-pagar {
            background: #F59E0B;
            color: #0B0B0D;
            border: none;
            border-radius: 10px;
            padding: 15px;
            width: 100%;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 16px;
            transition: background 0.2s;
        }
        .btn-pagar:hover { background: #FFB703; }
        .seguro { text-align: center; color: #9CA3AF; font-size: 12px; margin-top: 10px; }
    </style>
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="index.php">⚡ NSN Marketplace</a>
    <a class="navbar-link" href="carrito.php">← Volver al carrito</a>
</nav>

<div class="container">
    <h1 class="page-title">💳 Datos de pago</h1>
    <p class="page-subtitle">Ingresa los datos de tu tarjeta para completar la compra</p>

    <form method="POST">
    <div class="layout">

        <!-- FORMULARIO -->
        <div class="pago-form">

            <!-- TARJETA VISUAL -->
            <div class="tarjeta-visual">
                <div class="tarjeta-chip"></div>
                <div class="tarjeta-numero" id="preview-numero">•••• •••• •••• ••••</div>
                <div class="tarjeta-footer">
                    <div>
                        <span>Titular</span>
                        <strong id="preview-nombre">NOMBRE APELLIDO</strong>
                    </div>
                    <div>
                        <span>Vence</span>
                        <strong id="preview-exp">MM/AA</strong>
                    </div>
                </div>
            </div>

            <!-- TIPO TARJETA -->
            <div class="card">
                <h3>💳 Información de tarjeta</h3>
                <div class="tipo-tarjeta">
                    <div class="tipo-btn activo" onclick="selTipo(this)">VISA</div>
                    <div class="tipo-btn" onclick="selTipo(this)">Mastercard</div>
                    <div class="tipo-btn" onclick="selTipo(this)">AMEX</div>
                </div>

                <div class="form-group">
                    <label>Número de tarjeta</label>
                    <input type="text" name="numero_tarjeta" maxlength="19" placeholder="1234 5678 9012 3456"
                        oninput="formatNumero(this)" required>
                </div>
                <div class="form-group">
                    <label>Nombre del titular</label>
                    <input type="text" name="nombre_tarjeta" placeholder="Como aparece en la tarjeta"
                        oninput="document.getElementById('preview-nombre').textContent = this.value.toUpperCase() || 'NOMBRE APELLIDO'" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha de vencimiento</label>
                        <input type="text" name="exp" maxlength="5" placeholder="MM/AA"
                            oninput="formatExp(this)" required>
                    </div>
                    <div class="form-group">
                        <label>CVV</label>
                        <input type="password" name="cvv" maxlength="4" placeholder="•••" required>
                    </div>
                </div>
            </div>

            <!-- ENVÍO -->
            <div class="card">
                <h3>🚚 Método de envío</h3>
                <label class="envio-opcion">
                    <input type="radio" name="metodo_envio" value="domicilio" required onclick="actualizarTotal(50)">
                    <span class="envio-texto">🚚 Envío a domicilio<br><small style="color:#9CA3AF">3-5 días hábiles</small></span>
                    <span class="envio-precio">+$50.00</span>
                </label>
                <label class="envio-opcion">
                    <input type="radio" name="metodo_envio" value="recoger" onclick="actualizarTotal(0)">
                    <span class="envio-texto">🏪 Recoger en tienda<br><small style="color:#9CA3AF">Disponible hoy</small></span>
                    <span class="envio-precio">Gratis</span>
                </label>
            </div>

        </div>

        <!-- RESUMEN -->
        <div class="resumen-lado">
            <div class="card" style="position:sticky;top:20px;">
                <h3>📋 Resumen</h3>
                <div class="summary-row"><span>Subtotal</span><span>$<?= number_format($subtotal, 2) ?></span></div>
                <div class="summary-row"><span>Envío</span><span id="costo-envio">$0.00</span></div>
                <div class="summary-total">
                    <span>Total</span>
                    <span id="total-final">$<?= number_format($subtotal, 2) ?></span>
                </div>
                <input type="hidden" name="total_final" id="input-total" value="<?= $subtotal ?>">
                <button class="btn-pagar" name="pagar">🔒 Pagar ahora</button>
                <p class="seguro">🔐 Pago 100% seguro y encriptado</p>
            </div>
        </div>

    </div>
    </form>
</div>

<script>
    const subtotal = <?= $subtotal ?>;

    function actualizarTotal(envio) {
        const total = subtotal + envio;
        document.getElementById('costo-envio').textContent = envio > 0 ? '$' + envio.toFixed(2) : 'Gratis';
        document.getElementById('total-final').textContent = '$' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        document.getElementById('input-total').value = total.toFixed(2);
    }

    function formatNumero(input) {
        let val = input.value.replace(/\D/g, '').substring(0, 16);
        input.value = val.replace(/(.{4})/g, '$1 ').trim();
        document.getElementById('preview-numero').textContent = input.value.padEnd(19, '•').replace(/[0-9]/g, (c, i) => i < input.value.length - 4 ? '•' : c) || '•••• •••• •••• ••••';
        document.getElementById('preview-numero').textContent = input.value || '•••• •••• •••• ••••';
    }

    function formatExp(input) {
        let val = input.value.replace(/\D/g, '');
        if (val.length >= 2) val = val.substring(0,2) + '/' + val.substring(2,4);
        input.value = val;
        document.getElementById('preview-exp').textContent = input.value || 'MM/AA';
    }

    function selTipo(el) {
        document.querySelectorAll('.tipo-btn').forEach(b => b.classList.remove('activo'));
        el.classList.add('activo');
    }
</script>

</body>
</html>
