<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/conexion.php';
$mensaje = "";
$id_usuario = $_SESSION['id_usuario'];
$id_sucursal = $_SESSION['id_punto_venta'];

// Inicializar carrito en sesión si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// 1. AGREGAR PRODUCTO AL CARRITO DE VENTA
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_carrito'])) {
    $id_producto = intval($_POST['id_producto']);
    $cantidad = intval($_POST['cantidad']);

    // Verificar stock disponible en esta sucursal
    $stmt = $conn->prepare("SELECT p.id, p.codigo, p.nombre, p.precio_venta, i.stock_actual 
                            FROM productos p 
                            JOIN inventario_sucursal i ON p.id = i.id_producto 
                            WHERE p.id = ? AND i.id_punto_venta = ?");
    $stmt->bind_param("ii", $id_producto, $id_sucursal);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($prod = $res->fetch_assoc()) {
        $en_carrito = isset($_SESSION['carrito'][$id_producto]) ? $_SESSION['carrito'][$id_producto]['cantidad'] : 0;
        if (($cantidad + $en_carrito) <= $prod['stock_actual'] && $cantidad > 0) {
            if (isset($_SESSION['carrito'][$id_producto])) {
                $_SESSION['carrito'][$id_producto]['cantidad'] += $cantidad;
            } else {
                $_SESSION['carrito'][$id_producto] = [
                    'id' => $prod['id'],
                    'codigo' => $prod['codigo'],
                    'nombre' => $prod['nombre'],
                    'precio' => $prod['precio_venta'],
                    'cantidad' => $cantidad
                ];
            }
        } else {
            $mensaje = "<div class='alert alert-danger'>Stock insuficiente en esta sucursal (Disponible: {$prod['stock_actual']}).</div>";
        }
    }
}

// 2. VACIAR CARRITO
if (isset($_GET['vaciar'])) {
    $_SESSION['carrito'] = [];
    header("Location: pos.php");
    exit();
}

// 3. FINALIZAR VENTA Y DESCONTAR STOCK
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['finalizar_venta']) && !empty($_SESSION['carrito'])) {
    $total_venta = 0;
    foreach ($_SESSION['carrito'] as $item) {
        $total_venta += $item['precio'] * $item['cantidad'];
    }

    // Insertar cabecera de venta
    $stmt_v = $conn->prepare("INSERT INTO ventas (id_punto_venta, id_usuario, total) VALUES (?, ?, ?)");
    $stmt_v->bind_param("iid", $id_sucursal, $id_usuario, $total_venta);
    $stmt_v->execute();
    $id_venta = $stmt_v->insert_id;

    // Insertar detalles y restar del inventario de la sucursal
    $stmt_det = $conn->prepare("INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
    $stmt_stock = $conn->prepare("UPDATE inventario_sucursal SET stock_actual = stock_actual - ? WHERE id_punto_venta = ? AND id_producto = ?");

    foreach ($_SESSION['carrito'] as $item) {
        $subtotal = $item['precio'] * $item['cantidad'];
        $stmt_det->bind_param("iiidd", $id_venta, $item['id'], $item['cantidad'], $item['precio'], $subtotal);
        $stmt_det->execute();

        $stmt_stock->bind_param("iii", $item['cantidad'], $id_sucursal, $item['id']);
        $stmt_stock->execute();
    }

    $_SESSION['carrito'] = [];
    $mensaje = "<div class='alert alert-success'>¡Venta #$id_venta registrada con éxito por <strong>Bs. " . number_format($total_venta, 2) . "</strong>! Stock actualizado.</div>";
}

// 4. CONSULTAR PRODUCTOS DISPONIBLES EN ESTA SUCURSAL Y VENTA DIARIA DEL USUARIO
$productos_disp = $conn->query("SELECT p.id, p.codigo, p.nombre, p.precio_venta, i.stock_actual 
                                FROM productos p 
                                JOIN inventario_sucursal i ON p.id = i.id_producto 
                                WHERE i.id_punto_venta = $id_sucursal AND i.stock_actual > 0 
                                ORDER BY p.nombre ASC");

$hoy_usuario = $conn->query("SELECT COALESCE(SUM(total), 0) AS total_hoy 
                             FROM ventas 
                             WHERE id_usuario = $id_usuario AND DATE(fecha) = CURDATE()")->fetch_assoc()['total_hoy'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta - Tienda Inés</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">← Volver al Panel Principal</a>
        <span class="navbar-text text-white">
            Caja: <strong><?php echo htmlspecialchars($_SESSION['sucursal']); ?></strong> | 
            Mi Venta Hoy: <span class="badge bg-success fs-6">Bs. <?php echo number_format($hoy_usuario, 2); ?></span>
        </span>
    </div>
</nav>

<div class="container">
    <?php echo $mensaje; ?>

    <div class="row">
        <!-- SELECCIONAR PRODUCTOS -->
        <div class="col-md-5">
            <div class="card mb-4">
                <div class="card-header bg-success text-white fw-bold">Agregar Producto a la Venta</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Producto (Stock disponible)</label>
                            <select name="id_producto" class="form-select" required>
                                <?php while ($p = $productos_disp->fetch_assoc()): ?>
                                    <option value="<?php echo $p['id']; ?>">
                                        <?php echo htmlspecialchars($p['nombre']); ?> — Bs. <?php echo number_format($p['precio_venta'], 2); ?> (Disp: <?php echo $p['stock_actual']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Cantidad</label>
                            <input type="number" name="cantidad" class="form-control" value="1" min="1" required>
                        </div>
                        <button type="submit" name="agregar_carrito" class="btn btn-success w-100">+ Añadir al Ticket</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- TICKET / CARRITO ACTUAL -->
        <div class="col-md-7">
            <div class="card">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <span>Detalle de Venta Actual</span>
                    <a href="pos.php?vaciar=1" class="btn btn-outline-light btn-sm">Limpiar Ticket</a>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Producto</th>
                                <th>Cant.</th>
                                <th>P. Unit.</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total = 0;
                            if (!empty($_SESSION['carrito'])):
                                foreach ($_SESSION['carrito'] as $item): 
                                    $sub = $item['precio'] * $item['cantidad'];
                                    $total += $sub;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['nombre']); ?></td>
                                    <td><?php echo $item['cantidad']; ?></td>
                                    <td>Bs. <?php echo number_format($item['precio'], 2); ?></td>
                                    <td class="fw-bold">Bs. <?php echo number_format($sub, 2); ?></td>
                                </tr>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                                <tr><td colspan="4" class="text-center text-muted">No hay productos en el ticket actual.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-light rounded">
                        <h4 class="mb-0">Total a Cobrar:</h4>
                        <h3 class="mb-0 text-success fw-bold">Bs. <?php echo number_format($total, 2); ?></h3>
                    </div>

                    <?php if ($total > 0): ?>
                        <form method="POST" class="mt-3">
                            <button type="submit" name="finalizar_venta" class="btn btn-primary btn-lg w-100 fw-bold">Cobrar y Registrar Venta</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
