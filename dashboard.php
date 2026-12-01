<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}

$rol = $_SESSION['rol'];
$nombre = $_SESSION['nombre'];
$sucursal = $_SESSION['sucursal'] ?? 'Global';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - Tienda Inés</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard.php">
                <img src="img/logo.png" alt="Logo" width="38" height="38" class="d-inline-block align-text-top me-2 bg-white rounded p-1">
                Tienda Inés
            </a>
            <div class="d-flex text-white align-items-center">
                <span class="me-3">
                    Usuario: <strong><?php echo htmlspecialchars($nombre); ?></strong> | 
                    Rol: <span class="badge bg-info text-dark text-uppercase"><?php echo $rol; ?></span> |
                    Sucursal: <strong><?php echo htmlspecialchars($sucursal); ?></strong>
                </span>
                <a href="backend/cerrar_sesion.php" class="btn btn-outline-danger btn-sm">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h3 class="mb-4">Bienvenido al Sistema, <?php echo htmlspecialchars($nombre); ?></h3>

        <div class="row g-3">
            
            <?php if ($rol === 'admin'): ?>
                <div class="col-md-4">
                    <div class="card border-primary h-100">
                        <div class="card-header bg-primary text-white">Gestión de Usuarios</div>
                        <div class="card-body">
                            <p class="card-text">Crear, editar o eliminar Administradores, Gerentes y Vendedores.</p>
                            <a href="usuarios.php" class="btn btn-primary w-100">Administrar Usuarios</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-primary h-100">
                        <div class="card-header bg-primary text-white">Puntos de Venta y Catálogo</div>
                        <div class="card-body">
                            <p class="card-text">Registrar nuevas sucursales y administrar el catálogo general de productos.</p>
                            <a href="productos.php" class="btn btn-primary w-100">Sucursales y Productos</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($rol === 'gerente' || $rol === 'admin'): ?>
                <div class="col-md-4">
                    <div class="card border-warning h-100">
                        <div class="card-header bg-warning text-dark fw-bold">Reportes y Rendimiento</div>
                        <div class="card-body">
                            <p class="card-text">Ver cálculo de venta diaria y cuánto vendió cada vendedor.</p>
                            <a href="reportes.php" class="btn btn-warning w-100">Ver Reportes</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($rol === 'vendedor' || $rol === 'gerente' || $rol === 'admin'): ?>
                <div class="col-md-4">
                    <div class="card border-success h-100">
                        <div class="card-header bg-success text-white">Punto de Venta (Caja)</div>
                        <div class="card-body">
                            <p class="card-text">Registrar ventas de productos y consultar el total vendido hoy.</p>
                            <a href="pos.php" class="btn btn-success w-100">Abrir Caja</a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-warning h-100">
                        <div class="card-header bg-warning text-dark fw-bold">Inventario y Reposición</div>
                        <div class="card-body">
                            <p class="card-text">Revisar stock disponible y aumentar productos en tu punto de venta.</p>
                            <a href="reposicion.php" class="btn btn-warning w-100">Control de Stock</a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-danger h-100">
                        <div class="card-header bg-danger text-white fw-bold">Alertas y Sugerencias</div>
                        <div class="card-body">
                            <p class="card-text">Avisar productos por acabarse o anotar pedidos nuevos de los clientes.</p>
                            <a href="sugerencias.php" class="btn btn-danger w-100">Abrir Panel de Avisos</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>

</body>
</html>
