<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.html');
    exit;
}

require_once __DIR__ . '/conexion.php';

$correoSesion = $_SESSION['usuario'];
$usuario = [
    'Nombre' => 'Usuario',
    'Correo' => $correoSesion,
    'Rol' => 'Usuario Normal',
    'Género' => 'No indicado',
    'Notificaciones' => 'No'
];

$stmt = $conexion->prepare('SELECT Nombre, Correo, Rol, `Género`, Notificaciones FROM usuarios WHERE Correo = ? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('s', $correoSesion);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if ($resultado && $resultado->num_rows > 0) {
        $usuario = array_merge($usuario, $resultado->fetch_assoc());
    }
    $stmt->close();
}

function escapar($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil - We are Strings</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { min-height: 100vh; background: #faf9ff; color: #333; }
        header { display: flex; justify-content: space-between; align-items: center; padding: 20px 8%; background: #fff; border-bottom: 1px solid #e5e7eb; }
        .logo { color: #6c5ce7; font-weight: bold; text-decoration: none; font-size: 18px; }
        nav { display: flex; gap: 20px; }
        nav a { color: #666; text-decoration: none; font-size: 14px; }
        nav a:hover { color: #6c5ce7; }
        main { width: min(100% - 40px, 1000px); margin: 40px auto; }
        h1 { color: #5f4bb6; margin-bottom: 8px; }
        .intro { color: #666; margin-bottom: 28px; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .card { background: #fff; border: 1px solid #e8e5f5; border-radius: 14px; padding: 22px; box-shadow: 0 4px 14px rgba(48, 38, 105, .05); }
        .card h2 { color: #5f4bb6; font-size: 19px; margin-bottom: 16px; }
        .dato { display: flex; justify-content: space-between; gap: 16px; border-bottom: 1px solid #f0eef7; padding: 10px 0; font-size: 14px; }
        .dato:last-child { border-bottom: 0; }
        .dato strong { color: #555; }
        .dato span { color: #777; text-align: right; }
        .vacio { color: #888; font-size: 14px; line-height: 1.5; }
        ul { padding-left: 20px; color: #666; line-height: 1.8; font-size: 14px; }
        .boton { display: inline-block; margin-top: 24px; padding: 11px 20px; border-radius: 20px; background: #6c5ce7; color: #fff; text-decoration: none; font-size: 14px; }
        @media (max-width: 700px) { header { padding: 18px 20px; } nav { gap: 10px; } .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header>
        <a class="logo" href="index.php">🎸 We are Strings</a>
        <nav>
            <a href="index.php">Inicio</a>
            <a href="mis_instrumentos.html">Cuida tu instrumento</a>
        </nav>
    </header>

    <main>
        <h1>Mi perfil</h1>
        <p class="intro">Aquí puedes consultar tu información de registro y tus preferencias musicales.</p>

        <div class="grid">
            <section class="card">
                <h2>Información de la cuenta</h2>
                <div class="dato"><strong>Nombre</strong><span><?= escapar($usuario['Nombre']) ?></span></div>
                <div class="dato"><strong>Correo</strong><span><?= escapar($usuario['Correo']) ?></span></div>
                <div class="dato"><strong>Rol</strong><span><?= escapar($usuario['Rol']) ?></span></div>
                <div class="dato"><strong>Género</strong><span><?= escapar($usuario['Género']) ?></span></div>
                <div class="dato"><strong>Notificaciones</strong><span><?= escapar($usuario['Notificaciones']) === 'Si' ? 'Sí' : 'No' ?></span></div>
            </section>

            <section class="card">
                <h2>Mi información musical</h2>
                <div id="datosMusicales"><p class="vacio">Todavía no has guardado información en “Cuida tu instrumento”.</p></div>
            </section>
        </div>

        <a class="boton" href="mis_instrumentos.html">Editar mi información musical</a>
    </main>

    <script>
        const datosMusicales = document.getElementById('datosMusicales');
        try {
            const perfil = JSON.parse(localStorage.getItem('perfilMusical') || 'null');
            if (perfil) {
                const instrumento = perfil.instrumentoRegistrado || {};
                const datos = [
                    ['Instrumento', perfil.instrumento],
                    ['Nivel', perfil.nivel],
                    ['Habilidades', perfil.habilidades],
                    ['¿Apoyas a otros músicos?', perfil.apoyar],
                    ['Servicios', perfil.servicios],
                    ['Modelo registrado', instrumento.modelo],
                    ['Tipo de puente', instrumento.puente],
                    ['Pastillas', instrumento.pastillas],
                    ['Calibre de cuerdas', instrumento.calibre]
                ].filter(([, valor]) => valor);

                if (datos.length) {
                    datosMusicales.innerHTML = datos.map(([etiqueta, valor]) =>
                        `<div class="dato"><strong>${etiqueta}</strong><span></span></div>`
                    ).join('');
                    datos.forEach(([, valor], indice) => {
                        datosMusicales.querySelectorAll('.dato span')[indice].textContent = valor;
                    });
                }
            }
        } catch (error) {
            console.warn('No se pudo leer la información musical guardada.', error);
        }
    </script>
</body>
</html>
