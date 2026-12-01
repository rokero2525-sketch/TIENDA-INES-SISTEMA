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
$id_sucursal = $_SESSION['id_punto_venta'];

// 1. REGISTRAR NUEVA ALERTA O SUGERENCIA (Cualquier rol puede enviarla)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enviar_aviso'])) {
    $tipo = $_POST['tipo'];
    $detalle = trim($_POST['detalle']);

    if (!empty($detalle)) {
        $stmt = $conn->prepare("INSERT INTO avisos_vendedores (id_punto_venta, id_usuario, tipo, detalle) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $id_sucursal, $id_usuario, $tipo, $detalle);
        if ($stmt->execute()) {
            $mensaje = "<div class='alert alert-success'>¡Aviso enviado correctamente al Gerente y Administrador!</div>";
        }
    }
}

// 2. MARCAR COMO ATENDIDO (Solo Gerente y Administrador)
if (isset($_GET['atender']) && ($rol === 'gerente' || $rol === 'admin')) {
    $id_aviso = intval($_GET['atender']);
    $conn->query("UPDATE avisos_vendedores SET estado = 'atendido' WHERE id = $id_aviso");
    $mensaje = "<div class='alert alert-info'>El aviso fue marcado como atendido.</div>";
}

// 3. CONSULTAR PRODUCTOS CON ALARMA DE STOCK BAJO EN ESTA SUCURSAL
$alarmas_stock = $conn->query("SELECT p.codigo, p.nombre, i.stock_actual, p.stock_minimo 
                               FROM inventario_sucursal i
                               JOIN productos p ON i.id_producto = p.id
                               WHERE i.id_punto_venta = $id_sucursal AND i.stock_actual <= p.stock_minimo
                               ORDER BY i.stock_actual ASC");

// 4. CONSULTAR LISTA DE AVISOS Y SUGERENCIAS
$filtro_sucursal = ($rol === 'admin') ? "" : "WHERE a.id_punto_venta = $id_sucursal";
$avisos = $conn->query("SELECT a.*, u.nombre AS vendedor, pv.nombre AS sucursal 
                        FROM avisos_vendedores a
                        JOIN usuarios u ON a.id_usuario = u.id
                        JOIN puntos_venta pv ON a.id_punto_venta = pv.id
                        $filtro_sucursal
                        ORDER BY a.estado ASC, a.fecha DESC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertas y Sugerencias - Tienda Inés</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">← Volver al Panel Principal</a>
        <span class="navbar-text text-white">Alertas de Stock y Sugerencias de Clientes</span>
    </div>
</nav>

<div class="container">
    <?php echo $mensaje; ?>

    <div class="row">
        <!-- COLUMNA IZQUIERDA: FORMULARIO PARA VENDEDORAS Y ALARMA AUTOMÁTICA -->
        <div class="col-md-5">
            <!-- Formulario de reporte -->
            <div class="card mb-4 border-danger">
                <div class="card-header bg-danger text-white fw-bold">Reportar Falta de Stock o Sugerencia</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label">¿Qué deseas reportar?</label>
                            <select name="tipo" class="form-select" required>
                                <option value="stock_bajo">⚠️ Alerta: Producto por acabarse / Falta stock</option>
                                <option value="sugerencia_cliente">💡 Sugerencia: Producto que pidió la gente</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Detalle o Producto</label>
                            <textarea name="detalle" class="form-control" rows="3" placeholder="Ej. Ya solo quedan 2 aceites de 1L / Varios clientes pidieron pilas AA" required></textarea>
                        </div>
                        <button type="submit" name="enviar_aviso" class="btn btn-danger w-100 fw-bold">Enviar Aviso</button>
                    </form>
                </div>
            </div>

            <!-- Alarma automática del sistema -->
            <div class="card mb-4">
                <div class="card-header bg-warning text-dark fw-bold">🔔 Alarma Automática (Stock Mínimo)</div>
                <div class="card-body p-2">
                    <?php if ($alarmas_stock->num_rows > 0): ?>
                        <ul class="list-group list-group-flush">
                            <?php while ($al = $alarmas_stock->fetch_assoc()): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center list-group-item-danger">
                                    <span><?php echo htmlspecialchars($al['nombre']); ?></span>
                                    <span class="badge bg-danger rounded-pill">Quedan: <?php echo $al['stock_actual']; ?></span>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-success text-center my-2 small fw-bold">Todo el stock está por encima del mínimo.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: PANEL DE AVISOS Y SUGERENCIAS -->
        <div class="col-md-7">
            <div class="card">
                <div class="card-header bg-dark text-white fw-bold">Muro de Avisos y Pedidos de Clientes</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Tipo</th>
                                <th>Detalle</th>
                                <th>Reportado por</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($av = $avisos->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php if ($av['tipo'] === 'stock_bajo'): ?>
                                            <span class="badge bg-danger">Falta Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-info text-dark">Cliente Pidió</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($av['detalle']); ?></strong><br>
                                        <small class="text-muted"><?php echo date("d/m H:i", strtotime($av['fecha'])); ?> - <?php echo htmlspecialchars($av['sucursal']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($av['vendedor']); ?></td>
                                    <td>
                                        <?php if ($av['estado'] === 'pendiente'): ?>
                                            <span class="badge bg-warning text-dark">Pendiente</span>
                                            <?php if ($rol === 'gerente' || $rol === 'admin'): ?>
                                                <a href="sugerencias.php?atender=<?php echo $av['id']; ?>" class="btn btn-sm btn-outline-success mt-1">✓ Atender</a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-success">Atendido</span>
                                        <?php endif; ?>
                                    </td>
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
