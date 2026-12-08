<?php
session_start();
include 'conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(["success" => false, "error" => "Acceso denegado. Debes iniciar sesión para realizar un pedido."]);
    exit();
}

$correo_usuario = $_SESSION['usuario'];
$stmt_usuario = $conexion->prepare('SELECT id_usuario, Nombre FROM usuarios WHERE Correo = ? LIMIT 1');
$stmt_usuario->bind_param('s', $correo_usuario);
$stmt_usuario->execute();
$row_user = $stmt_usuario->get_result()->fetch_assoc();
if (!$row_user) {
    echo json_encode(["success" => false, "error" => "No se encontró el usuario activo en la base de datos."]);
    exit();
}

$datos = json_decode(file_get_contents('php://input'), true);
if (!is_array($datos)) {
    $datos = $_POST;
}

$telefono = trim((string)($datos['telefono'] ?? ''));
$detalle_recibido = $datos['detalle'] ?? [];
if (!is_array($detalle_recibido) || count($detalle_recibido) === 0) {
    echo json_encode(["success" => false, "error" => "El carrito está vacío."]);
    exit();
}

$productos_pedido = [];
$total = 0;
$stmt_producto = $conexion->prepare('SELECT precio, stock FROM productos WHERE id = ? LIMIT 1');
foreach ($detalle_recibido as $item) {
    $producto_id = trim((string)($item['id'] ?? ''));
    $cantidad = filter_var($item['cantidad'] ?? 0, FILTER_VALIDATE_INT);
    if ($producto_id === '' || $cantidad === false || $cantidad < 1) {
        echo json_encode(["success" => false, "error" => "El detalle del pedido no es válido."]);
        exit();
    }

    $stmt_producto->bind_param('s', $producto_id);
    $stmt_producto->execute();
    $producto = $stmt_producto->get_result()->fetch_assoc();
    if (!$producto) {
        echo json_encode(["success" => false, "error" => "No se encontró uno de los productos del carrito."]);
        exit();
    }
    if ((int)$producto['stock'] < $cantidad) {
        echo json_encode(["success" => false, "error" => "No hay stock suficiente para el producto seleccionado."]);
        exit();
    }

    $precio = (float)$producto['precio'];
    $total += $precio * $cantidad;
    $productos_pedido[] = [$producto_id, $cantidad, $precio];
}

$conexion->begin_transaction();
try {
    $usuario_id = (int)$row_user['id_usuario'];
    $nombre_cliente = (string)$row_user['Nombre'];
    $stmt_pedido = $conexion->prepare(
        'INSERT INTO pedidos (usuario_id, nombre, telefono, total, fecha) VALUES (?, ?, ?, ?, NOW())'
    );
    $stmt_pedido->bind_param('issd', $usuario_id, $nombre_cliente, $telefono, $total);
    $stmt_pedido->execute();
    $id_pedido_nuevo = $conexion->insert_id;

    $stmt_detalle = $conexion->prepare(
        'INSERT INTO detalle_pedidos (pedido_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)'
    );
    $stmt_stock = $conexion->prepare('UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?');
    foreach ($productos_pedido as [$producto_id, $cantidad, $precio]) {
        $stmt_detalle->bind_param('isid', $id_pedido_nuevo, $producto_id, $cantidad, $precio);
        $stmt_detalle->execute();
        $stmt_stock->bind_param('isi', $cantidad, $producto_id, $cantidad);
        $stmt_stock->execute();
        if ($stmt_stock->affected_rows !== 1) {
            throw new RuntimeException('El stock cambió mientras se procesaba el pedido.');
        }
    }
    $conexion->commit();
    echo json_encode([
        "success" => true,
        "mensaje" => "Pedido registrado exitosamente para el usuario con sesión activa.",
        "id_pedido" => $id_pedido_nuevo
    ]);
} catch (Throwable $error) {
    $conexion->rollback();
    echo json_encode(["success" => false, "error" => "No se pudo registrar el pedido."]);
}

$conexion->close();
?>
