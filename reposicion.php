<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/conexion.php';
$mensaje = "";
$rol = $_SESSION['rol'];
$id_usuario = $_SESSION['id_usuario'];
$id_sucursal_usuario = $_SESSION['id_punto_venta'];

// 1. PROCESAR AUMENTO DE PRODUCTOS (SOLO SUMAR, NUNCA RESTAR)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['aumentar_stock'])) {
    $id_producto = intval($_POST['id_producto']);
    $cantidad = intval($_POST['cantidad']);
    // El admin puede elegir sucursal; el gerente y vendedor suman directamente en la suya
    $id_punto_venta = ($rol === 'admin') ? intval($_POST['id_punto_venta']) : $id_sucursal_usuario;
    $observacion = trim($_POST['observacion']);

    if ($cantidad > 0) {
        // Guardar historial de reposición (quién aumentó y cuánto)
        $stmt = $conn->prepare("INSERT INTO reposiciones (id_punto_venta, id_producto, id_usuario, cantidad, observacion) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiis", $id_punto_venta, $id_producto, $id_usuario, $cantidad, $observacion);
        $stmt->execute();

        // Sumar al inventario de esa sucursal
        $stmt_inv = $conn->prepare("INSERT INTO inventario_sucursal (id_punto_venta, id_producto, stock_actual) 
                                    VALUES (?, ?, ?) 
                                    ON DUPLICATE KEY UPDATE stock_actual = stock_actual + ?");
        $stmt_inv->bind_param("iiii", $id_punto_venta, $id_producto, $cantidad, $cantidad);
        
        if ($stmt_inv->execute()) {
            $mensaje = "<div class='alert alert-success'>Se aumentaron <strong>+$cantidad unidades</strong> correctamente al inventario.</div>";
        }
    } else {
        $mensaje = "<div class='alert alert-danger'>Error: Solo se permite aumentar cantidades mayores a 0.</div>";
    }
}

// 2. CONSULTAR INVENTARIO ACTUAL POR PUNTO DE VENTA
$filtro_sucursal = ($rol === 'admin') ? "" : "WHERE i.id_punto_venta = $id_sucursal_usuario";
$inventario = $conn->query("SELECT p.codigo, p.nombre AS producto, p.stock_minimo, pv.nombre AS sucursal, i.stock_actual 
                            FROM inventario_sucursal i
                            JOIN productos p ON i.id_producto = p.id
                            JOIN puntos_venta pv ON i.id_punto_venta = pv.id
                            $filtro_sucursal
                            ORDER BY i.stock_actual ASC");

// 3. CONSULTAR HISTORIAL DE ÚLTIMAS REPOSICIONES
$filtro_hist = ($rol === 'admin') ? "" : "WHERE r.id_punto_venta = $id_sucursal_usuario";
$historial_rep = $conn->query("SELECT r.fecha, r.cantidad, r.observacion, p.nombre AS producto, u.nombre AS usuario, pv.nombre AS sucursal
                               FROM reposiciones r
                               JOIN productos p ON r.id_producto = p.id
                               JOIN usuarios u ON r.id_usuario = u.id
                               JOIN puntos_venta pv ON r.id_punto_venta = pv.id
                               $filtro_hist
                               ORDER BY r.fecha DESC LIMIT 15");

$productos = $conn->query("SELECT id, codigo, nombre FROM productos ORDER BY nombre ASC");
$sucursales = $conn->query("SELECT id, nombre FROM puntos_venta WHERE estado = 1");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario y Reposición - Tienda Inés</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">← Volver al Panel Principal</a>
        <span class="navbar-text text-white">Control de Inventario y Reposición</span>
    </div>
</nav>

<div class="container">
    <?php echo $mensaje; ?>

    <div class="row">
        <!-- FORMULARIO PARA AUMENTAR STOCK (ACCESIBLE PARA LOS 3 ROLES) -->
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-warning text-dark fw-bold">+ Aumentar Productos al Stock</div>
                <div class="card-body">
                    <form method="POST">
                        <?php if ($rol === 'admin'): ?>
                            <div class="mb-2">
                                <label class="form-label">Punto de Venta</label>
                                <select name="id_punto_venta" class="form-select" required>
                                    <?php while ($s = $sucursales->fetch_assoc()): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['nombre']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="mb-2">
                            <label class="form-label">Seleccionar Producto</label>
                            <select name="id_producto" class="form-select" required>
                                <?php while ($p = $productos->fetch_assoc()): ?>
                                    <option value="<?php echo $p['id']; ?>">
                                        [<?php echo htmlspecialchars($p['codigo']); ?>] <?php echo htmlspecialchars($p['nombre']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Cantidad a Aumentar</label>
                            <input type="number" name="cantidad" class="form-control" min="1" placeholder="Ej. 12" required>
                            <small class="text-muted">Solo se permite sumar unidades.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Motivo / Observación</label>
                            <input type="text" name="observacion" class="form-control" placeholder="Ej. Ingreso de mercadería">
                        </div>

                        <button type="submit" name="aumentar_stock" class="btn btn-warning w-100 fw-bold">Aumentar Inventario</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- TABLA DE STOCK ACTUAL Y ALERTAS -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-dark text-white fw-bold">Stock Actual por Punto de Venta</div>
                <div class="card-body table-responsive" style="max-height: 400px;">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Sucursal</th>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Stock</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($inv = $inventario->fetch_assoc()): ?>
                                <?php $bajo = $inv['stock_actual'] <= $inv['stock_minimo']; ?>
                                <tr class="<?php echo $bajo ? 'table-danger' : ''; ?>">
                                    <td><?php echo htmlspecialchars($inv['sucursal']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($inv['codigo']); ?></span></td>
                                    <td><?php echo htmlspecialchars($inv['producto']); ?></td>
                                    <td class="fw-bold fs-5"><?php echo $inv['stock_actual']; ?></td>
                                    <td>
                                        <?php if ($bajo): ?>
                                            <span class="badge bg-danger">Falta Reponer</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">OK</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- HISTORIAL DE QUIÉN AUMENTÓ PRODUCTOS -->
            <div class="card">
                <div class="card-header bg-secondary text-white fw-bold">Historial Reciente de Aumentos (Auditoría)</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Responsable</th>
                                <th>Sucursal</th>
                                <th>Producto</th>
                                <th>Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($hr = $historial_rep->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date("d/m/Y H:i", strtotime($hr['fecha'])); ?></td>
                                    <td><?php echo htmlspecialchars($hr['usuario']); ?></td>
                                    <td><?php echo htmlspecialchars($hr['sucursal']); ?></td>
                                    <td><?php echo htmlspecialchars($hr['producto']); ?></td>
                                    <td class="text-success fw-bold">+<?php echo $hr['cantidad']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
