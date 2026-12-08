<?php
require_once __DIR__ . '/admin_funciones.php';

$mensaje = '';
$tipoMensaje = 'exito';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'insertar') {
    try {
        if (!validar_csrf($_POST['csrf_token'] ?? null)) {
            throw new RuntimeException('Solicitud no válida. Recarga la página e inténtalo nuevamente.');
        }

        $validacion = validar_producto($_POST);
        if ($validacion['errores']) {
            throw new RuntimeException(implode(' ', $validacion['errores']));
        }

        $producto = $validacion['datos'];
        $id = strtolower((string)(function_exists('iconv')
            ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $producto['nombre'])
            : $producto['nombre']));
        $id = trim((string)preg_replace('/[^a-z0-9]+/', '-', $id), '-');
        $id = $id !== '' ? $id : 'producto';
        $idBase = $id;
        $numero = 2;

        $verificarId = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE id = ?');
        while (true) {
            $verificarId->execute([$id]);
            if ((int)$verificarId->fetchColumn() === 0) {
                break;
            }
            $id = $idBase . '-' . $numero++;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO productos (id, nombre, precio, categoria, tipo, descripcion, stock)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $id,
            $producto['nombre'],
            $producto['precio'],
            $producto['categoria'],
            $producto['tipo'],
            $producto['descripcion'],
            $producto['stock'],
        ]);
        $mensaje = 'Producto insertado correctamente.';
    } catch (PDOException | RuntimeException $error) {
        $mensaje = $error instanceof RuntimeException
            ? $error->getMessage()
            : 'No se pudo completar la operación.';
        $tipoMensaje = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insertar producto | We Are Strings</title>
    <style>
        * { box-sizing: border-box; margin: 0; font-family: Arial, sans-serif; }
        body { min-height: 100vh; display: flex; background: #f5f3ff; color: #333; }
        aside { width: 220px; padding: 28px 20px; background: #5f4bb6; color: white; position: fixed; height: 100%; }
        aside h1 { font-size: 20px; margin-bottom: 42px; }
        aside p { margin-bottom: 18px; color: #ded8ff; font-size: 13px; }
        aside a { display: block; padding: 12px; margin-bottom: 8px; border-radius: 7px; color: white; text-decoration: none; }
        aside a.activo, aside a:hover { background: #8070d5; }
        main { flex: 1; padding: 34px; margin-left: 220px; max-width: 1150px; }
        h2 { color: #4e3d9d; margin-bottom: 22px; }
        .panel { background: white; padding: 24px; border-radius: 12px; box-shadow: 0 3px 14px #36257718; }
        .formulario { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 16px; }
        label { display: flex; flex-direction: column; gap: 6px; font-size: 12px; font-weight: bold; color: #555; }
        input, select, textarea { padding: 10px; border: 1px solid #d9d5eb; border-radius: 6px; font-size: 13px; }
        textarea { resize: vertical; min-height: 42px; }
        .ancho-completo { grid-column: 1 / -1; }
        button { border: 0; border-radius: 6px; padding: 10px 18px; cursor: pointer; font-weight: bold; background: #6c5ce7; color: white; }
        .mensaje { padding: 12px; border-radius: 6px; margin-bottom: 20px; background: #e7f8ed; color: #23723c; }
        .mensaje.error { background: #ffe8e8; color: #a22b2b; }
        @media (max-width: 800px) { body { display: block; } aside { width: 100%; position: relative; height: auto; } main { margin-left: 0; padding: 18px; } .formulario { grid-template-columns: 1fr; } .ancho-completo { grid-column: auto; } }
    </style>
</head>
<body>
    <aside>
        <h1>We are Strings</h1>
        <p>Panel de administrador</p>
        <a href="admin_crud.php" class="activo">Insertar producto</a>
        <a href="admin_actualizar.php">Actualizar producto</a>
        <a href="admin_mostrar.php">Mostrar productos</a>
        <a href="admin_eliminar.php">Eliminar producto</a>
        <a href="index.php">Volver al inicio</a>
    </aside>

    <main>
        <h2>Insertar producto</h2>
        <?php if ($mensaje !== ''): ?>
            <div class="mensaje <?= $tipoMensaje === 'error' ? 'error' : '' ?>"><?= escapar($mensaje) ?></div>
        <?php endif; ?>

        <section class="panel" id="insertar">
            <h3>Nuevo producto</h3>
            <form class="formulario" method="POST">
                <input type="hidden" name="accion" value="insertar">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <label>Nombre<input name="nombre" required></label>
                <label>Precio<input name="precio" type="number" min="0" step="0.01" required></label>
                <label>Categoría<select name="categoria"><option>Instrumentos</option><option>Accesorios</option><option>Servicios</option></select></label>
                <label>Tipo<input name="tipo" required placeholder="Guitarra"></label>
                <label>Stock<input name="stock" type="number" min="0" required></label>
                <label class="ancho-completo">Descripción<textarea name="descripcion"></textarea></label>
                <div class="ancho-completo"><button type="submit">Guardar producto</button></div>
            </form>
        </section>
    </main>
</body>
</html>
