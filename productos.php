<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/conexion.php';
$mensaje = "";

// 1. CREAR NUEVO PUNTO DE VENTA (SUCURSAL)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_sucursal'])) {
    $nombre_suc = trim($_POST['nombre_sucursal']);
    $direccion = trim($_POST['direccion']);

    $stmt = $conn->prepare("INSERT INTO puntos_venta (nombre, direccion) VALUES (?, ?)");
    $stmt->bind_param("ss", $nombre_suc, $direccion);
    if ($stmt->execute()) {
        $mensaje = "<div class='alert alert-success'>Punto de venta registrado correctamente.</div>";
    }
}

// 2. CREAR NUEVO PRODUCTO EN EL CATÁLOGO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_producto'])) {
    $codigo = trim($_POST['codigo']);
    $nombre_prod = trim($_POST['nombre_producto']);
    $p_compra = floatval($_POST['precio_compra']);
    $p_venta = floatval($_POST['precio_venta']);
    $stock_min = intval($_POST['stock_minimo']);

    $stmt = $conn->prepare("INSERT INTO productos (codigo, nombre, precio_compra, precio_venta, stock_minimo) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssddi", $codigo, $nombre_prod, $p_compra, $p_venta, $stock_min);
    
    if ($stmt->execute()) {
        $mensaje = "<div class='alert alert-success'>Producto agregado al catálogo.</div>";
    } else {
        $mensaje = "<div class='alert alert-danger'>Error: El código de producto ya existe.</div>";
    }
}

// 3. CONSULTAR DATOS
$sucursales = $conn->query("SELECT * FROM puntos_venta ORDER BY id ASC");
$productos = $conn->query("SELECT * FROM productos ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sucursales y Productos - Tienda Inés</title>
    <!-- Recuerda poner aquí la ruta completa de bootstrap.min.css -->
    <link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/estilos.css">

</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">← Volver al Panel Principal</a>
        <span class="navbar-text text-white">Puntos de Venta y Catálogo de Productos</span>
    </div>
</nav>

<div class="container">
    <?php echo $mensaje; ?>

    <!-- SECCIÓN 1: PUNTOS DE VENTA -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">Nuevo Punto de Venta</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label">Nombre de Sucursal</label>
                            <input type="text" name="nombre_sucursal" class="form-control" placeholder="Ej. Tienda Inés - El Alto" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Dirección</label>
                            <input type="text" name="direccion" class="form-control" placeholder="Ej. Av. 6 de Marzo #45" required>
                        </div>
                        <button type="submit" name="crear_sucursal" class="btn btn-primary w-100">Registrar Sucursal</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Sucursales Activas</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-secondary">
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Dirección</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($s = $sucursales->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $s['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($s['nombre']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($s['direccion']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <hr>

    <!-- SECCIÓN 2: CATÁLOGO DE PRODUCTOS -->
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white fw-bold">Agregar Producto al Catálogo</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label">Código</label>
                            <input type="text" name="codigo" class="form-control" placeholder="Ej. PROD-001" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Nombre del Producto</label>
                            <input type="text" name="nombre_producto" class="form-control" placeholder="Ej. Camisa Casual M" required>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">Precio Compra (Bs.)</label>
                                <input type="number" step="0.01" name="precio_compra" class="form-control" required>
                            </div>
                            <div class="col">
                                <label class="form-label">Precio Venta (Bs.)</label>
                                <input type="number" step="0.01" name="precio_venta" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stock Mínimo (Alerta)</label>
                            <input type="number" name="stock_minimo" class="form-control" value="5" required>
                        </div>
                        <button type="submit" name="crear_producto" class="btn btn-success w-100">Guardar Producto</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Catálogo General de Productos</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>P. Compra</th>
                                <th>P. Venta</th>
                                <th>Stock Mín.</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($p = $productos->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($p['codigo']); ?></span></td>
                                    <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                                    <td>Bs. <?php echo number_format($p['precio_compra'], 2); ?></td>
                                    <td class="fw-bold text-success">Bs. <?php echo number_format($p['precio_venta'], 2); ?></td>
                                    <td><?php echo $p['stock_minimo']; ?> unid.</td>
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

