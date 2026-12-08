<?php
require_once __DIR__ . '/admin_funciones.php';

$mensaje = '';
$tipoMensaje = 'exito';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['accion'] ?? '') === 'actualizar')) {
    try {
        if (!validar_csrf($_POST['csrf_token'] ?? null)) {
            throw new RuntimeException('Solicitud no válida. Recarga la página e inténtalo nuevamente.');
        }
        $id = trim((string)($_POST['id'] ?? ''));
        if ($id === '') {
            throw new RuntimeException('No se indicó el producto que se actualizará.');
        }
        $validacion = validar_producto($_POST);
        if ($validacion['errores']) {
            throw new RuntimeException(implode(' ', $validacion['errores']));
        }
        $producto = $validacion['datos'];
        $stmt = $pdo->prepare(
            'UPDATE productos SET nombre = ?, precio = ?, categoria = ?, tipo = ?, descripcion = ?, stock = ? WHERE id = ?'
        );
        $stmt->execute([
            $producto['nombre'], $producto['precio'], $producto['categoria'],
            $producto['tipo'], $producto['descripcion'], $producto['stock'], $id,
        ]);
        $mensaje = $stmt->rowCount() > 0 ? 'Producto actualizado correctamente.' : 'No se realizaron cambios.';
    } catch (PDOException | RuntimeException $error) {
        $mensaje = $error instanceof RuntimeException ? $error->getMessage() : 'No se pudo actualizar el producto.';
        $tipoMensaje = 'error';
    }
}

$productos = $pdo->query('SELECT id, nombre FROM productos ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);

$prodActualizar = null;
$idEditar = $_GET['id_editar'] ?? '';
if (!empty($idEditar)) {
    $stmtSel = $pdo->prepare('SELECT id, nombre, precio, categoria, tipo, descripcion, stock FROM productos WHERE id = ?');
    $stmtSel->execute([$idEditar]);
    $prodActualizar = $stmtSel->fetch(PDO::FETCH_ASSOC);
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualizar productos | We Are Strings</title>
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
        .buscador-productos { position: relative; }
        .buscador-productos input { width: 100%; }
        .resultados-productos { display: grid; gap: 6px; margin-top: 8px; max-height: 260px; overflow-y: auto; }
        .resultado-producto { display: block; padding: 10px 12px; border: 1px solid #e5e1f2; border-radius: 6px; color: #44358d; text-decoration: none; background: #faf9ff; font-size: 13px; }
        .resultado-producto:hover, .resultado-producto.seleccionado { background: #eeeaff; border-color: #b7acf0; }
        .sin-resultados { padding: 10px 12px; color: #777; font-size: 13px; }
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
        <a href="admin_crud.php#insertar">Insertar producto</a>
        <a href="admin_actualizar.php" class="activo">Actualizar producto</a>
        <a href="admin_mostrar.php">Mostrar productos</a>
        <a href="admin_eliminar.php">Eliminar producto</a>
        <a href="index.php">Volver al inicio</a>
    </aside>

    <main>
        <h2>Actualizar productos</h2>
        <?php if ($mensaje !== ''): ?>
            <div class="mensaje <?= $tipoMensaje === 'error' ? 'error' : '' ?>"><?= escapar($mensaje) ?></div>
        <?php endif; ?>

        <section class="panel">
            <h3>Selecciona el producto a modificar</h3>
            <div class="buscador-productos ancho-completo">
                <label for="buscar-producto">Buscar producto</label>
                <input
                    id="buscar-producto"
                    type="search"
                    placeholder="Escribe el nombre o ID del producto..."
                    autocomplete="off"
                    aria-controls="resultados-productos"
                >
                <div id="resultados-productos" class="resultados-productos">
                    <?php foreach ($productos as $p): ?>
                        <a
                            class="resultado-producto <?= $idEditar === $p['id'] ? 'seleccionado' : '' ?>"
                            href="admin_actualizar.php?id_editar=<?= urlencode((string)$p['id']) ?>"
                            data-busqueda="<?= escapar(strtolower($p['nombre'] . ' ' . $p['id'])) ?>"
                        >
                            <?= escapar($p['nombre']) ?> <span>(ID: <?= escapar($p['id']) ?>)</span>
                        </a>
                    <?php endforeach; ?>
                    <p class="sin-resultados" hidden>No se encontraron productos.</p>
                </div>
            </div>

            <?php if ($prodActualizar): ?>
            <form class="formulario" method="POST" style="margin-top: 20px;">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= escapar($prodActualizar['id']) ?>">
                <label>Nombre<input name="nombre" value="<?= escapar($prodActualizar['nombre']) ?>" required></label>
                <label>Precio<input name="precio" type="number" min="0" step="0.01" value="<?= escapar($prodActualizar['precio']) ?>" required></label>
                <label>Categoria<select name="categoria">
                    <option <?= $prodActualizar['categoria'] === 'Instrumentos' ? 'selected' : '' ?>>Instrumentos</option>
                    <option <?= $prodActualizar['categoria'] === 'Accesorios' ? 'selected' : '' ?>>Accesorios</option>
                    <option <?= $prodActualizar['categoria'] === 'Servicios' ? 'selected' : '' ?>>Servicios</option>
                </select></label>
                <label>Tipo<input name="tipo" value="<?= escapar($prodActualizar['tipo']) ?>" required></label>
                <label>Stock<input name="stock" type="number" min="0" value="<?= escapar($prodActualizar['stock']) ?>" required></label>
                <label class="ancho-completo">Descripcion<textarea name="descripcion"><?= escapar($prodActualizar['descripcion']) ?></textarea></label>
                <div class="ancho-completo"><button type="submit">Actualizar cambios</button></div>
            </form>
            <?php endif; ?>
        </section>
    </main>
    <script>
        const buscador = document.getElementById('buscar-producto');
        const resultados = [...document.querySelectorAll('.resultado-producto')];
        const sinResultados = document.querySelector('.sin-resultados');

        buscador.addEventListener('input', () => {
            const consulta = buscador.value.trim().toLowerCase();
            let visibles = 0;

            resultados.forEach((resultado) => {
                const coincide = resultado.dataset.busqueda.includes(consulta);
                resultado.hidden = !coincide;
                if (coincide) visibles++;
            });

            sinResultados.hidden = visibles !== 0;
        });
    </script>
</body>
</html>
