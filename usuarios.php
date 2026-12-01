<?php
session_start();
// Verificar que sea Administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/conexion.php';
$mensaje = "";

// 1. PROCESAR CREACIÓN DE NUEVO USUARIO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_usuario'])) {
    $nombre = trim($_POST['nombre']);
    $usuario = trim($_POST['usuario']);
    $password = trim($_POST['password']);
    $rol = $_POST['rol'];
    $id_punto_venta = $_POST['id_punto_venta'];

    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, usuario, password, rol, id_punto_venta) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $nombre, $usuario, $password, $rol, $id_punto_venta);
    
    if ($stmt->execute()) {
        $mensaje = "<div class='alert alert-success'>Usuario creado correctamente.</div>";
    } else {
        $mensaje = "<div class='alert alert-danger'>Error: El nombre de usuario ya existe.</div>";
    }
}

// 2. PROCESAR ELIMINACIÓN DE USUARIO
if (isset($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    // Evitar que el administrador se elimine a sí mismo
    if ($id_eliminar != $_SESSION['id_usuario']) {
        $conn->query("DELETE FROM usuarios WHERE id = $id_eliminar");
        $mensaje = "<div class='alert alert-warning'>Usuario eliminado.</div>";
    }
}

// 3. CONSULTAR LISTA DE USUARIOS Y SUCURSALES
$usuarios = $conn->query("SELECT u.*, p.nombre AS sucursal FROM usuarios u LEFT JOIN puntos_venta p ON u.id_punto_venta = p.id ORDER BY u.id DESC");
$sucursales = $conn->query("SELECT * FROM puntos_venta WHERE estado = 1");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Tienda Inés</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/estilos.css">

</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">← Volver al Panel Principal</a>
        <span class="navbar-text text-white">Administración de Usuarios</span>
    </div>
</nav>

<div class="container">
    <?php echo $mensaje; ?>

    <div class="row">
        <!-- FORMULARIO PARA AGREGAR USUARIO -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fw-bold">Agregar Nuevo Usuario</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" name="nombre" class="form-control" placeholder="Ej. Ana López" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Usuario de Ingreso</label>
                            <input type="text" name="usuario" class="form-control" placeholder="Ej. ana_ventas" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Contraseña</label>
                            <input type="text" name="password" class="form-control" placeholder="Ej. 1234" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Rol / Sección</label>
                            <select name="rol" class="form-select" required>
                                <option value="vendedor">Vendedor</option>
                                <option value="gerente">Gerente</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Punto de Venta Asignado</label>
                            <select name="id_punto_venta" class="form-select" required>
                                <?php while ($suc = $sucursales->fetch_assoc()): ?>
                                    <option value="<?php echo $suc['id']; ?>"><?php echo htmlspecialchars($suc['nombre']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" name="crear_usuario" class="btn btn-primary w-100">Guardar Usuario</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- TABLA DE USUARIOS EXISTENTES -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Usuarios Registrados en Tienda Inés</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Nombre</th>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Sucursal</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = $usuarios->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['nombre']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($u['usuario']); ?></strong></td>
                                    <td>
                                        <?php 
                                        $badge = $u['rol'] === 'admin' ? 'bg-primary' : ($u['rol'] === 'gerente' ? 'bg-warning text-dark' : 'bg-success');
                                        ?>
                                        <span class="badge <?php echo $badge; ?> text-uppercase"><?php echo $u['rol']; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['sucursal']); ?></td>
                                    <td>
                                        <?php if ($u['id'] != $_SESSION['id_usuario']): ?>
                                            <a href="usuarios.php?eliminar=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Seguro que deseas eliminar este usuario?');">Eliminar</a>
                                        <?php else: ?>
                                            <span class="text-muted small">En uso</span>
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
