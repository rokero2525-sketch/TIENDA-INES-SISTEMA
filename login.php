<?php
session_start();
require_once '../config/conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = trim($_POST['usuario']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT u.id, u.nombre, u.password, u.rol, u.id_punto_venta, p.nombre AS sucursal 
                            FROM usuarios u 
                            LEFT JOIN puntos_venta p ON u.id_punto_venta = p.id 
                            WHERE u.usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $fila = $resultado->fetch_assoc();
        
        if ($password === $fila['password']) {
            $_SESSION['id_usuario'] = $fila['id'];
            $_SESSION['nombre'] = $fila['nombre'];
            $_SESSION['rol'] = $fila['rol'];
            $_SESSION['id_punto_venta'] = $fila['id_punto_venta'];
            $_SESSION['sucursal'] = $fila['sucursal'];

            header("Location: ../dashboard.php");
            exit();
        }
    }
    
    header("Location: ../index.php?error=1");
    exit();
}
?>
