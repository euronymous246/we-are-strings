<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$rol = strtolower(trim((string)($_SESSION['rol'] ?? '')));
if (empty($_SESSION['usuario']) || !in_array($rol, ['admin', 'administrador'], true)) {
    header('Location: login.html');
    exit;
}

$pdo = new PDO('mysql:host=localhost;dbname=we_are_strings;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    return escapar((string)$_SESSION['csrf_token']);
}

function validar_csrf(?string $token): bool
{
    return is_string($token) && hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token);
}

/** @return array{datos: array<string, mixed>, errores: array<int, string>} */
function validar_producto(array $origen): array
{
    $nombre = trim((string)($origen['nombre'] ?? ''));
    $tipo = trim((string)($origen['tipo'] ?? ''));
    $descripcion = trim((string)($origen['descripcion'] ?? ''));
    $categoria = (string)($origen['categoria'] ?? '');
    $precioTexto = trim((string)($origen['precio'] ?? ''));
    $stockTexto = trim((string)($origen['stock'] ?? ''));
    $errores = [];

    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'El nombre es obligatorio y no puede superar 150 caracteres.';
    }
    if ($tipo === '' || mb_strlen($tipo) > 100) {
        $errores[] = 'El tipo es obligatorio y no puede superar 100 caracteres.';
    }
    if (!is_numeric($precioTexto) || (float)$precioTexto < 0 || !is_finite((float)$precioTexto)) {
        $errores[] = 'El precio debe ser un número mayor o igual a cero.';
    }
    if (!preg_match('/^\d+$/', $stockTexto)) {
        $errores[] = 'El stock debe ser un número entero mayor o igual a cero.';
    }
    if (!in_array($categoria, ['Instrumentos', 'Accesorios', 'Servicios'], true)) {
        $errores[] = 'La categoría seleccionada no es válida.';
    }
    if (mb_strlen($descripcion) > 1000) {
        $errores[] = 'La descripción no puede superar 1000 caracteres.';
    }

    return [
        'datos' => [
            'nombre' => $nombre,
            'precio' => (float)$precioTexto,
            'categoria' => $categoria,
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'stock' => (int)$stockTexto,
        ],
        'errores' => $errores,
    ];
}
