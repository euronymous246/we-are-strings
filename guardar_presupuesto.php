<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function responder(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['success' => false, 'error' => 'Método no permitido.']);
}

if (empty($_SESSION['usuario'])) {
    responder(401, ['success' => false, 'error' => 'Inicia sesión para guardar el presupuesto.']);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    responder(400, ['success' => false, 'error' => 'No se recibieron datos válidos.']);
}

$telefono = trim((string)($data['telefono'] ?? ''));
$tarjetaUltimos4 = trim((string)($data['tarjeta_ultimos4'] ?? ''));
if (!preg_match('/^[0-9 +()\-]{7,20}$/', $telefono)) {
    responder(400, ['success' => false, 'error' => 'Ingresa un teléfono válido.']);
}
if (!preg_match('/^\d{4}$/', $tarjetaUltimos4)) {
    responder(400, ['success' => false, 'error' => 'La tarjeta no es válida.']);
}

$servicios = [
    'Ajuste y calibración ($150)' => ['nombre' => 'Ajuste y calibración', 'precio' => 150],
    'Cambio completo de cuerdas y limpieza ($300)' => ['nombre' => 'Cambio completo de cuerdas y limpieza', 'precio' => 300],
    'Mantenimiento electrónico ($500)' => ['nombre' => 'Mantenimiento electrónico', 'precio' => 500],
    'Pulido de trastes de guitarra ($150)' => ['nombre' => 'Pulido de trastes de guitarra', 'precio' => 150],
    'Reparación de clavijas ($350)' => ['nombre' => 'Reparación de clavijas', 'precio' => 350],
    'Limpieza y mantenimiento general ($800)' => ['nombre' => 'Limpieza y mantenimiento general', 'precio' => 800],
];
$extrasDisponibles = [
    'Incluir funda protectora acolchada (+$50)' => ['nombre' => 'Funda protectora acolchada', 'precio' => 50],
    'Afinador digital de bolsillo (+$80)' => ['nombre' => 'Afinador digital de bolsillo', 'precio' => 80],
    'Kit de limpieza (+$120)' => ['nombre' => 'Kit de limpieza', 'precio' => 120],
];

$servicioId = (string)($data['servicio'] ?? '');
if (!isset($servicios[$servicioId])) {
    responder(400, ['success' => false, 'error' => 'Selecciona un servicio válido.']);
}

$urgencia = (string)($data['urgencia'] ?? '0');
if (!in_array($urgencia, ['0', '100'], true)) {
    responder(400, ['success' => false, 'error' => 'La urgencia seleccionada no es válida.']);
}

$extrasRecibidos = $data['extras'] ?? [];
if (!is_array($extrasRecibidos)) {
    responder(400, ['success' => false, 'error' => 'Los extras enviados no son válidos.']);
}

$extrasElegidos = [];
$total = $servicios[$servicioId]['precio'] + (int)$urgencia;
foreach ($extrasRecibidos as $extraId) {
    $extraId = (string)$extraId;
    if (!isset($extrasDisponibles[$extraId])) {
        responder(400, ['success' => false, 'error' => 'Uno de los extras seleccionados no es válido.']);
    }
    $extrasElegidos[] = $extrasDisponibles[$extraId]['nombre'];
    $total += $extrasDisponibles[$extraId]['precio'];
}

$tipoServicio = $servicios[$servicioId]['nombre'];
$urgenciaTexto = $urgencia === '100' ? 'Exprés' : 'Normal';
$extrasTexto = implode(', ', $extrasElegidos);

$servidor = 'localhost';
$usuarioBd = 'root';
$passwordBd = '';
$nombreBd = 'we_are_strings';

try {
    $conexion = new mysqli($servidor, $usuarioBd, $passwordBd, $nombreBd);
    $conexion->set_charset('utf8mb4');

    $carritoRecibido = $data['carrito'] ?? [];
    if (!is_array($carritoRecibido)) {
        responder(400, ['success' => false, 'error' => 'El carrito enviado no es válido.']);
    }

    $productosCarrito = [];
    $totalCarrito = 0;
    $stmtProducto = $conexion->prepare('SELECT nombre, precio, stock FROM productos WHERE id = ?');
    foreach ($carritoRecibido as $item) {
        $productoId = (string)($item['id'] ?? '');
        $cantidad = filter_var($item['cantidad'] ?? 0, FILTER_VALIDATE_INT);
        if ($productoId === '' || $cantidad === false || $cantidad < 1) {
            responder(400, ['success' => false, 'error' => 'Uno de los productos del carrito no es válido.']);
        }

        $stmtProducto->bind_param('s', $productoId);
        $stmtProducto->execute();
        $producto = $stmtProducto->get_result()->fetch_assoc();
        if (!$producto || $cantidad > (int)$producto['stock']) {
            responder(400, ['success' => false, 'error' => 'Un producto ya no tiene stock suficiente.']);
        }

        $subtotal = (float)$producto['precio'] * $cantidad;
        $totalCarrito += $subtotal;
        $productosCarrito[] = $producto['nombre'] . ' x' . $cantidad;
    }
    $stmtProducto->close();
    $total += $totalCarrito;
    if ($productosCarrito) {
        $extrasTexto .= ($extrasTexto !== '' ? ' | ' : '') . 'Productos: ' . implode(', ', $productosCarrito);
    }

    $stmtUsuario = $conexion->prepare('SELECT id_usuario FROM usuarios WHERE Correo = ?');
    $stmtUsuario->bind_param('s', $_SESSION['usuario']);
    $stmtUsuario->execute();
    $resultadoUsuario = $stmtUsuario->get_result();
    $usuario = $resultadoUsuario->fetch_assoc();
    $stmtUsuario->close();

    if (!$usuario) {
        $conexion->close();
        responder(401, ['success' => false, 'error' => 'No se encontró la cuenta de la sesión. Inicia sesión de nuevo.']);
    }

    $usuarioId = (int)$usuario['id_usuario'];
    $stmt = $conexion->prepare(
        'INSERT INTO presupuestos (usuario_id, tipo_servicio, urgencia, extras, precio_total) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('isssd', $usuarioId, $tipoServicio, $urgenciaTexto, $extrasTexto, $total);
    $stmt->execute();
    $presupuestoId = $stmt->insert_id;
    $stmt->close();
    $conexion->close();

    responder(200, ['success' => true, 'id' => $presupuestoId, 'mensaje' => 'Presupuesto guardado.']);
} catch (Throwable $error) {
    if (isset($conexion) && $conexion instanceof mysqli) {
        $conexion->close();
    }
    error_log('Error al guardar presupuesto: ' . $error->getMessage());
    responder(500, ['success' => false, 'error' => 'No se pudo guardar el presupuesto en la base de datos.']);
}
