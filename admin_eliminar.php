<?php
require_once __DIR__ . '/admin_funciones.php';

$mensaje = '';
$tipoMensaje = 'exito';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    try {
        if (!validar_csrf($_POST['csrf_token'] ?? null)) {
            throw new RuntimeException('Solicitud no válida. Recarga la página e inténtalo nuevamente.');
        }
        $id = trim((string)($_POST['id'] ?? ''));
        if ($id === '') {
            throw new RuntimeException('No se indicó el producto que se eliminará.');
        }
        $stmt = $pdo->prepare('DELETE FROM productos WHERE id = ?');
        $stmt->execute([$id]);
        $mensaje = $stmt->rowCount() > 0 ? 'Producto eliminado correctamente.' : 'No se encontró el producto.';
    } catch (PDOException | RuntimeException $error) {
        $mensaje = $error instanceof RuntimeException ? $error->getMessage() : 'No se pudo eliminar el producto.';
        $tipoMensaje = 'error';
    }
    header('Location: admin_eliminar.php?mensaje=' . rawurlencode($mensaje) . '&tipo=' . rawurlencode($tipoMensaje));
    exit;
}

$productos = $pdo->query(
    'SELECT id, nombre, precio, categoria, stock FROM productos ORDER BY nombre'
)->fetchAll(PDO::FETCH_ASSOC);

$mensaje = (string)($_GET['mensaje'] ?? '');
$tipoMensaje = ($_GET['tipo'] ?? 'exito') === 'error' ? 'error' : 'exito';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar productos | We Are Strings</title>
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
        .mensaje { padding: 12px; border-radius: 6px; margin-bottom: 20px; background: #e7f8ed; color: #23723c; }
        .mensaje.error { background: #ffe8e8; color: #a22b2b; }
        .buscador { width: 100%; padding: 11px 13px; margin-top: 18px; border: 1px solid #d9d5eb; border-radius: 6px; font-size: 14px; }
        .sin-resultados { margin-top: 16px; color: #666; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 16px; }
        th, td { text-align: left; padding: 12px 8px; border-bottom: 1px solid #eee; }
        th { color: #5f4bb6; }
        button { border: 0; border-radius: 6px; padding: 7px 12px; cursor: pointer; font-weight: bold; background: #e95757; color: white; }
        @media (max-width: 800px) { body { display: block; } aside { width: 100%; position: relative; height: auto; } main { margin-left: 0; padding: 18px; } }
    </style>
</head>
<body>
    <aside>
        <h1>We are Strings</h1>
        <p>Panel de administrador</p>
        <a href="admin_crud.php#insertar">Insertar producto</a>
        <a href="admin_actualizar.php">Actualizar producto</a>
        <a href="admin_mostrar.php">Mostrar productos</a>
        <a href="admin_eliminar.php" class="activo">Eliminar producto</a>
        <a href="index.php">Volver al inicio</a>
    </aside>

    <main>
        <h2>Eliminar productos</h2>
        <?php if ($mensaje !== ''): ?>
            <div class="mensaje <?= $tipoMensaje === 'error' ? 'error' : '' ?>"><?= escapar($mensaje) ?></div>
        <?php endif; ?>

        <section class="panel">
            <h3>Selecciona el producto que deseas eliminar</h3>
            <input class="buscador" type="search" id="buscadorProductos" placeholder="Escribe el ID o nombre del producto..." autocomplete="off">
            <p class="sin-resultados" id="instruccionBusqueda">Escribe para buscar un producto.</p>
            <p class="sin-resultados" id="sinResultados" hidden>No se encontraron productos.</p>
            <table id="tablaProductos" hidden>
                <thead><tr><th>ID</th><th>Nombre</th><th>Categoria</th><th>Precio</th><th>Stock</th><th>Accion</th></tr></thead>
                <tbody>
                <?php foreach ($productos as $producto): ?>
                    <tr data-id="<?= escapar((string)$producto['id']) ?>" data-nombre="<?= escapar((string)$producto['nombre']) ?>">
                        <td><?= escapar((string)$producto['id']) ?></td>
                        <td><?= escapar((string)$producto['nombre']) ?></td>
                        <td><?= escapar((string)$producto['categoria']) ?></td>
                        <td>$<?= number_format((float)$producto['precio'], 2) ?></td>
                        <td><?= (int)$producto['stock'] ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Eliminar este producto?');">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="id" value="<?= escapar((string)$producto['id']) ?>">
                                <button type="submit">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
    <script>
        const buscador = document.getElementById('buscadorProductos');
        const tabla = document.getElementById('tablaProductos');
        const filas = document.querySelectorAll('#tablaProductos tbody tr');
        const instruccion = document.getElementById('instruccionBusqueda');
        const sinResultados = document.getElementById('sinResultados');

        function normalizar(texto) {
            return texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        }

        function coincidePorInicio(texto, termino) {
            return termino.split(/\s+/).every(function (palabra) {
                const escapada = palabra.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                return new RegExp('(^|[\\s-])' + escapada).test(texto);
            });
        }

        buscador.addEventListener('input', function () {
            const texto = normalizar(this.value.trim());
            const buscando = texto.length > 0;
            let encontrados = 0;

            filas.forEach(function (fila) {
                const id = normalizar(fila.dataset.id || '');
                const nombre = normalizar(fila.dataset.nombre || '');
                const coincide = buscando && (coincidePorInicio(id, texto) || coincidePorInicio(nombre, texto));
                fila.hidden = !coincide;
                if (coincide) encontrados++;
            });

            tabla.hidden = !buscando || encontrados === 0;
            instruccion.hidden = buscando;
            sinResultados.hidden = !buscando || encontrados > 0;
        });
    </script>
</body>
</html>
