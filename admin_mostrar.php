<?php
require_once __DIR__ . '/admin_funciones.php';

$desde = trim((string)($_GET['desde'] ?? ''));
$hasta = trim((string)($_GET['hasta'] ?? ''));
$producto = trim((string)($_GET['producto'] ?? ''));
$usuario = trim((string)($_GET['usuario'] ?? ''));
$errores = [];

if ($desde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    $errores[] = 'La fecha inicial no es válida.';
    $desde = '';
}
if ($hasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    $errores[] = 'La fecha final no es válida.';
    $hasta = '';
}
if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
    $errores[] = 'La fecha inicial no puede ser posterior a la fecha final.';
}

$condiciones = [];
$parametros = [];
if ($desde !== '') {
    $condiciones[] = 'p.fecha >= ?';
    $parametros[] = $desde . ' 00:00:00';
}
if ($hasta !== '') {
    $condiciones[] = 'p.fecha <= ?';
    $parametros[] = $hasta . ' 23:59:59';
}
if ($producto !== '') {
    $condiciones[] = '(pr.nombre LIKE ? OR d.producto_id LIKE ?)';
    $parametros[] = '%' . $producto . '%';
    $parametros[] = '%' . $producto . '%';
}
if ($usuario !== '') {
    $condiciones[] = '(p.nombre LIKE ? OR u.Nombre LIKE ? OR u.Correo LIKE ? OR CAST(p.usuario_id AS CHAR) LIKE ?)';
    $parametros[] = '%' . $usuario . '%';
    $parametros[] = '%' . $usuario . '%';
    $parametros[] = '%' . $usuario . '%';
    $parametros[] = '%' . $usuario . '%';
}

$pedidos = [];
if (!$errores) {
    $sql = <<<'SQL'
        SELECT
            p.id AS pedido_id,
            p.fecha,
            p.nombre AS nombre_pedido,
            p.telefono,
            p.total,
            u.Nombre AS nombre_usuario,
            u.Correo AS correo_usuario,
            d.producto_id,
            pr.nombre AS nombre_producto,
            d.cantidad,
            (d.cantidad * d.precio_unitario) AS subtotal
        FROM pedidos p
        LEFT JOIN usuarios u ON u.id_usuario = p.usuario_id
        LEFT JOIN detalle_pedidos d ON d.pedido_id = p.id
        LEFT JOIN productos pr ON pr.id = d.producto_id
    SQL;
    if ($condiciones) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }
    $sql .= ' ORDER BY p.fecha DESC, p.id DESC, d.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$totalPedidos = count(array_unique(array_column($pedidos, 'pedido_id')));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mostrar productos | We Are Strings</title>
    <style>
        * { box-sizing: border-box; margin: 0; font-family: Arial, sans-serif; }
        body { min-height: 100vh; display: flex; background: #f5f3ff; color: #333; }
        aside { width: 220px; padding: 28px 20px; background: #5f4bb6; color: white; position: fixed; height: 100%; }
        aside h1 { font-size: 20px; margin-bottom: 42px; }
        aside p { margin-bottom: 18px; color: #ded8ff; font-size: 13px; }
        aside a { display: block; padding: 12px; margin-bottom: 8px; border-radius: 7px; color: white; text-decoration: none; }
        aside a.activo, aside a:hover { background: #8070d5; }
        main { flex: 1; padding: 34px; margin-left: 220px; max-width: 1250px; }
        h2 { color: #4e3d9d; margin-bottom: 22px; }
        .panel { background: white; padding: 24px; border-radius: 12px; box-shadow: 0 3px 14px #36257718; }
        .filtros { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 18px; align-items: end; }
        label { display: flex; flex-direction: column; gap: 6px; font-size: 12px; font-weight: bold; color: #555; }
        input { width: 100%; padding: 10px; border: 1px solid #d9d5eb; border-radius: 6px; font-size: 13px; }
        button, .limpiar { border: 0; border-radius: 6px; padding: 10px 18px; cursor: pointer; font-weight: bold; background: #6c5ce7; color: white; text-decoration: none; text-align: center; font-size: 13px; }
        .limpiar { background: #ece9fa; color: #4e3d9d; }
        .acciones { display: flex; gap: 8px; }
        .mensaje { padding: 12px; border-radius: 6px; margin-bottom: 20px; background: #ffe8e8; color: #a22b2b; }
        .resumen { color: #666; font-size: 13px; margin: 20px 0 10px; }
        .tabla-contenedor { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { text-align: left; padding: 11px 8px; border-bottom: 1px solid #eee; vertical-align: top; }
        th { color: #5f4bb6; white-space: nowrap; }
        .sin-detalle { color: #a06b00; font-style: italic; }
        .sin-resultados { padding: 22px 8px; color: #777; text-align: center; }
        @media (max-width: 900px) { .filtros { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 800px) { body { display: block; } aside { width: 100%; position: relative; height: auto; } main { margin-left: 0; padding: 18px; } }
        @media (max-width: 560px) { .filtros { grid-template-columns: 1fr; } .acciones { flex-direction: column; } }
    </style>
</head>
<body>
    <aside>
        <h1>We are Strings</h1>
        <p>Panel de administrador</p>
        <a href="admin_crud.php#insertar">Insertar producto</a>
        <a href="admin_actualizar.php">Actualizar producto</a>
        <a href="admin_mostrar.php" class="activo">Mostrar productos</a>
        <a href="admin_eliminar.php">Eliminar producto</a>
        <a href="index.php">Volver al inicio</a>
    </aside>

    <main>
        <h2>Mostrar productos</h2>
        <?php if ($errores): ?>
            <div class="mensaje"><?= escapar(implode(' ', $errores)) ?></div>
        <?php endif; ?>

        <section class="panel">
            <h3>Pedidos registrados</h3>
            <form method="GET" class="filtros">
                <label>Desde<input type="date" name="desde" value="<?= escapar($desde) ?>"></label>
                <label>Hasta<input type="date" name="hasta" value="<?= escapar($hasta) ?>"></label>
                <label>Producto<input type="search" name="producto" value="<?= escapar($producto) ?>" placeholder="Ej. gui" autocomplete="off"></label>
                <label>Usuario<input type="search" name="usuario" value="<?= escapar($usuario) ?>" placeholder="Nombre, correo o ID" autocomplete="off"></label>
                <div class="acciones">
                    <button type="submit">Buscar</button>
                    <a class="limpiar" href="admin_mostrar.php">Limpiar</a>
                </div>
            </form>

            <p class="resumen">Pedidos encontrados: <strong><?= $totalPedidos ?></strong></p>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>Pedido</th><th>Fecha</th><th>Usuario</th><th>Contacto</th>
                            <th>Producto</th><th>Cantidad</th><th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$pedidos): ?>
                        <tr><td colspan="7" class="sin-resultados">No se encontraron pedidos con esos filtros.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pedidos as $pedido): ?>
                            <tr>
                                <td>#<?= escapar((string)$pedido['pedido_id']) ?></td>
                                <td><?= escapar((string)$pedido['fecha']) ?></td>
                                <td>
                                    <?= escapar((string)($pedido['nombre_usuario'] ?: $pedido['nombre_pedido'])) ?><br>
                                    <small><?= escapar((string)($pedido['correo_usuario'] ?: 'Sin correo')) ?></small>
                                </td>
                                <td><?= escapar((string)$pedido['telefono']) ?></td>
                                <td>
                                    <?php if ($pedido['producto_id'] === null): ?>
                                        <span class="sin-detalle">Sin detalle guardado</span>
                                    <?php else: ?>
                                        <?= escapar((string)($pedido['nombre_producto'] ?: $pedido['producto_id'])) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= $pedido['cantidad'] === null ? '—' : (int)$pedido['cantidad'] ?></td>
                                <td>$<?= number_format((float)$pedido['total'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
