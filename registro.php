<?php
$servidor = "localhost";
$usuario_bd = "root";
$password_bd = "";
$nombre_bd = "we_are_strings";

$conexion = new mysqli($servidor, $usuario_bd, $password_bd, $nombre_bd);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';
    $conf_contrasena = $_POST['conf_contrasena'] ?? '';
    $rol = $_POST['rol'] ?? '';
    $genero = $_POST['genero'] ?? '';
    $notificaciones = isset($_POST['notificaciones']) ? "Si" : "No";

    if ($contrasena !== $conf_contrasena) {
        echo "<script>alert('Las contraseñas no coinciden.'); window.location.href='registro.html';</script>";
        exit();
    }

    $sql = "INSERT INTO usuarios (Nombre, Correo, Contraseña, Rol, Género, Notificaciones) 
            VALUES ('$nombre', '$correo', '$contrasena', '$rol', '$genero', '$notificaciones')";

    if ($conexion->query($sql) === TRUE) {
        echo "<script>alert('¡Registro exitoso!'); window.location.href='login.html';</script>";
        exit();
    } else {
        echo "<script>alert('Error en la BD: " . addslashes($conexion->error) . "'); window.location.href='registro.html';</script>";
        exit();
    }
}

$conexion->close();
?>