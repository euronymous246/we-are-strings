<?php
session_start();

$conexion = new mysqli('localhost', 'root', '', 'we_are_strings');

if ($conexion->connect_error) {
    die('Error de conexion: ' . $conexion->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = $_POST['correo'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    $stmt = $conexion->prepare(
        'SELECT Correo, Rol FROM usuarios WHERE Correo = ? AND Contraseña = ? LIMIT 1'
    );
    $stmt->bind_param('ss', $correo, $contrasena);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();
        $_SESSION['usuario'] = $usuario['Correo'];
        $_SESSION['rol'] = $usuario['Rol'];

        $rol = strtolower(trim($usuario['Rol']));
        $destino = in_array($rol, ['admin', 'administrador'], true)
            ? 'admin_crud.php'
            : 'index.php';

        echo "<script>alert('Bienvenido a We Are Strings'); window.location.href='" . $destino . "';</script>";
    } else {
        echo "<script>alert('Correo o contrasena incorrectos.'); window.location.href='login.html';</script>";
    }

    $stmt->close();
    exit;
}

$conexion->close();
