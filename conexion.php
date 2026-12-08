<?php
$conexion = new mysqli('localhost', 'root', '', 'we_are_strings');

if ($conexion->connect_error) {
    http_response_code(500);
    die('Error de conexión con la base de datos: ' . $conexion->connect_error);
}

$conexion->set_charset('utf8mb4');
?>
