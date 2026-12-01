<?php
session_start();
if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol'] !== 'gerente' && $_SESSION['rol'] !== 'admin')) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/conexion.php';
$rol = $_SESSION['rol'];
$id_sucursal = $_SESSION['id_punto_venta'];

// Fecha seleccionada (por defecto hoy)
$fecha_filtro = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$condicion_sucursal = ($rol === 'admin') ? "" : "AND v.id_punto_venta = $id_sucursal";

// 1. CÁLCULO DE VENTA DIARIA TOTAL
$sql_diaria = "SELECT COALESCE(SUM(v.total), 0) AS total_dia, COUNT(v.id) AS cantidad_ventas 
               FROM ventas v 
               WHERE DATE(v.fecha) = ? $condicion_sucursal";
$stmt = $conn->prepare($sql_diaria);
$stmt->bind_param("s", $fecha_filtro);
$stmt->execute();
$resumen_dia = $stmt->get_result()->fetch_assoc();

// 2. RENDIMIENTO: CUÁNTO VENDIÓ CADA VENDEDOR EN ESA FECHA
$sql_vendedores = "SELECT u.nombre AS vendedor, pv.nombre AS sucursal, COUNT(v.id) AS num_ventas, COALESCE(SUM(v.total), 0) AS total_vendido
                   FROM usuarios u
                   LEFT JOIN puntos_venta pv ON u.id_punto_venta = pv.id
                   LEFT JOIN ventas v ON u.id = v.id_usuario AND DATE(v.fecha) = ?
                   WHERE u.rol IN ('vendedor', 'gerente') " . ($rol === 'admin' ? "" : "AND u.id_punto_venta = $id_sucursal") . "
                   GROUP BY u.id
                   ORDER BY total_vendido DESC";
$stmt_vend = $conn->prepare($sql_vendedores);
$stmt_vend->bind_param("s", $fecha_filtro);
$stmt_vend->execute();
$ventas_vendedores = $stmt_vend->get_result();

// 3. ÚLTIMAS VENTAS DETALLADAS DEL DÍA
$sql_historial = "SELECT v.id, v.fecha, v.total, u.nombre AS vendedor, pv.nombre AS sucursal
                  FROM ventas v
                  JOIN usuarios u ON v.id_usuario = u.id
                  JOIN puntos_venta pv ON v.id_punto_venta = pv.id
                  WHERE DATE(v.fecha) = ? $condicion_sucursal
                  ORDER BY v.fecha DESC";
$stmt_hist = $conn->prepare($sql_historial);
$stmt_hist->bind_param("s", $fecha_filtro);
$stmt_hist->execute();
$historial = $stmt_hist->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Venta - Tienda Inés</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">← Volver al Panel Principal</a>
        <span class="navbar-text text-white">Reportes y Control de Ventas</span>
    </div>
</nav>

<div class="container">
    <!-- FILTRO POR FECHA -->
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">Reporte del día: <strong><?php echo date("d/m/Y", strtotime($fecha_filtro)); ?></strong></h5>
            <form method="GET" class="d-flex gap-2">
                <input type="date" name="fecha" class="form-control" value="<?php echo $fecha_filtro; ?>">
                <button type="submit" class="btn btn-primary">Consultar Fecha</button>
            </form>
        </div>
    </div>

    <!-- TARJETAS DE CÁLCULO DIARIO -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6 class="text-uppercase">Total Vendido en el Día</h6>
                    <h2 class="fw-bold mb-0">Bs. <?php echo number_format($resumen_dia['total_dia'], 2); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6 class="text-uppercase">Cantidad de Ventas Realizadas</h6>
                    <h2 class="fw-bold mb-0"><?php echo $resumen_dia['cantidad_ventas']; ?> tickets</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- RENDIMIENTO POR VENDEDOR -->
    <div class="card mb-4">
        <div class="card-header bg-warning text-dark fw-bold">Rendimiento por Vendedor (¿Cuánto vendió cada uno?)</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Vendedor(a)</th>
                        <th>Punto de Venta</th>
                        <th>Tickets Emitidos</th>
                        <th>Total Vendido</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($vv = $ventas_vendedores->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($vv['vendedor']); ?></td>
                            <td><?php echo htmlspecialchars($vv['sucursal']); ?></td>
                            <td><?php echo $vv['num_ventas']; ?></td>
                            <td class="fw-bold text-success fs-5">Bs. <?php echo number_format($vv['total_vendido'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- HISTORIAL DE TICKETS DEL DÍA -->
    <div class="card">
        <div class="card-header bg-dark text-white fw-bold">Detalle de Ventas del Día</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="table-secondary">
                    <tr>
                        <th># Ticket</th>
                        <th>Hora</th>
                        <th>Sucursal</th>
                        <th>Vendedor</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($h = $historial->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $h['id']; ?></td>
                            <td><?php echo date("H:i:s", strtotime($h['fecha'])); ?></td>
                            <td><?php echo htmlspecialchars($h['sucursal']); ?></td>
                            <td><?php echo htmlspecialchars($h['vendedor']); ?></td>
                            <td class="fw-bold">Bs. <?php echo number_format($h['total'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>

