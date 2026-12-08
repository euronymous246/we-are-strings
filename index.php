<?php
session_start();
$usuario_autenticado = isset($_SESSION['usuario']) ? 'true' : 'false';
$enlace_usuario = isset($_SESSION['usuario']) ? 'perfil.php' : 'login.html?v=2';
$es_administrador = in_array(strtolower(trim((string)($_SESSION['rol'] ?? ''))), ['admin', 'administrador'], true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Somos Cuerdas</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #ffffff;
            color: #333333;
            position: relative;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        .barra-navegacion {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 80px;
            background-color: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            position: relative;
            z-index: 10;
        }

        .logotipo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: bold;
            color: #6c5ce7;
            text-decoration: none;
        }

        .icono-guitarra {
            width: 30px;
            height: auto;
        }

        .enlaces-nav {
            display: flex;
            gap: 30px;
        }

        .enlaces-nav a {
            text-decoration: none;
            color: #666666;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .enlaces-nav a.activo, 
        .enlaces-nav a:hover {
            color: #6c5ce7;
            font-weight: bold;
        }

        .acciones-nav {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .input-buscar {
            padding: 6px 12px;
            border: 1px solid #ccc;
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .input-buscar:focus {
            outline: none;
            border-color: #6c5ce7;
            box-shadow: 0 0 8px rgba(108, 92, 231, 0.25);
        }

        .boton-buscar {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }

        .enlace-crud {
            padding: 9px 13px;
            border-radius: 6px;
            background-color: #6c5ce7;
            color: #ffffff;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .enlace-crud:hover {
            background-color: #5f4bb6;
        }

        .enlace-usuario {
            width: 38px;
            height: 38px;
            background-color: #f3f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            text-decoration: none;
            border: 1px solid #dbe1ee;
        }

        .enlace-usuario:hover {
            background-color: #6c5ce7;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108, 92, 231, 0.3);
            border-color: #6c5ce7;
        }

        .enlace-usuario svg {
            width: 20px;
            height: 20px;
            fill: #6c5ce7;
            transition: fill 0.3s ease;
        }

        .enlace-usuario:hover svg {
            fill: #ffffff;
        }

        .contenedor-principal {
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 20px;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .seccion-hero {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 60px;
        }

        .texto-hero {
            max-width: 450px;
        }

        .texto-hero h1 {
            font-size: 48px;
            color: #5f4bb6;
            margin-bottom: 15px;
        }

        .texto-hero p {
            color: #666666;
            font-size: 15px;
            line-height: 1.5;
            margin-bottom: 25px;
        }

        .boton-principal {
            background-color: #6c5ce7;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .boton-principal:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(108, 92, 231, 0.35);
        }

        .imagen-hero img {
            width: 380px;
            border-radius: 20px;
            display: block;
        }

        .red-tarjetas {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .tarjeta {
            border: 1px solid #eaeaea;
            border-radius: 12px;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.9);
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
            backdrop-filter: blur(5px);
        }

        .tarjeta:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .icono-tarjeta {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .icono-naranja { background-color: #fff3e6; }
        .icono-verde { background-color: #e6f7f2; }
        .icono-rosa { background-color: #ffe6eb; }

        .tarjeta h3 {
            font-size: 15px;
            color: #222222;
            margin-bottom: 10px;
        }

        .tarjeta p {
            font-size: 12px;
            color: #777777;
            line-height: 1.4;
        }

        .img-tarjeta {
            width: 35px;
            height: 35px;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .pie-pagina {
            background-color: #f9f8ff;
            border-top: 1px solid #e5e7eb;
            padding: 30px 80px;
            margin-top: 60px;
            position: relative;
            z-index: 10;
        }

        .contenido-pie {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
        }

        .info-desarrolladores h4 {
            color: #5f4bb6;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .lista-desarrolladores {
            padding-left: 18px;
            color: #555555;
            font-size: 13px;
            line-height: 1.6;
        }

        .subtitulo-escuela {
            margin-top: 6px;
            font-size: 12px;
            color: #888888;
            font-style: italic;
        }

        .contacto-pie {
            display: flex;
            flex-direction: column;
            gap: 12px;
            align-items: flex-start;
        }

        .enlace-contacto, .enlace-instagram {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c5ce7;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .enlace-contacto:hover, .enlace-instagram:hover {
            color: #5f4bb6;
            text-decoration: underline;
        }

        .icono-social {
            width: 18px;
            height: 18px;
            object-fit: contain;
        }

        .cuerdas-derecha {
            position: fixed;
            bottom: -20px;
            right: -20px;
            width: 450px;
            height: 450px;
            pointer-events: none;
            z-index: 1;
            opacity: 0.35;
        }

        .modal-acceso {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-color: rgba(34, 29, 61, 0.45);
            z-index: 100;
        }

        .modal-acceso.visible { display: flex; }

        .contenido-modal {
            width: min(100%, 400px);
            padding: 30px;
            background-color: #ffffff;
            border: 1px solid #e6e0ff;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(48, 38, 105, 0.25);
            text-align: center;
        }

        .contenido-modal h2 {
            margin-bottom: 12px;
            color: #5f4bb6;
            font-size: 22px;
        }

        .contenido-modal p {
            margin-bottom: 24px;
            color: #666666;
            font-size: 14px;
            line-height: 1.5;
        }

        .boton-modal {
            padding: 10px 24px;
            border: none;
            border-radius: 20px;
            background-color: #6c5ce7;
            color: #ffffff;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .boton-modal:hover { background-color: #5f4bb6; }

        @media (max-width: 900px) {
            .barra-navegacion {
                padding: 18px 24px;
                gap: 18px;
                flex-wrap: wrap;
            }

            .enlaces-nav {
                order: 3;
                width: 100%;
                justify-content: center;
                gap: 24px;
            }

            .acciones-nav {
                margin-left: auto;
            }

            .seccion-hero {
                gap: 28px;
            }

            .texto-hero h1 {
                font-size: 40px;
            }

            .imagen-hero {
                flex: 1 1 320px;
            }

            .imagen-hero img {
                width: 100%;
                max-width: 380px;
                margin-left: auto;
            }

            .red-tarjetas {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .pie-pagina {
                padding: 30px 24px;
            }
        }

        @media (max-width: 700px) {
            .barra-navegacion {
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                align-items: center;
                padding: 14px 16px;
                gap: 12px;
            }

            .logotipo {
                min-width: 0;
            }

            .texto-logo {
                white-space: nowrap;
            }

            .acciones-nav {
                width: auto;
                margin-left: 0;
                gap: 8px;
            }

            .acciones-nav form {
                min-width: 0;
            }

            .input-buscar {
                width: clamp(105px, 28vw, 180px);
                min-width: 0;
            }

            .enlace-crud {
                padding: 8px;
                font-size: 11px;
            }

            .enlaces-nav {
                order: 3;
                grid-column: 1 / -1;
                width: 100%;
                justify-content: flex-start;
                gap: 18px;
                padding-top: 10px;
                border-top: 1px solid #f0eef8;
            }

            .enlaces-nav a {
                font-size: 13px;
            }

            .contenedor-principal {
                padding: 28px 16px;
            }

            .seccion-hero {
                flex-direction: column;
                align-items: stretch;
                margin-bottom: 40px;
                gap: 28px;
            }

            .texto-hero {
                max-width: none;
            }

            .texto-hero h1 {
                font-size: clamp(32px, 10vw, 40px);
            }

            .imagen-hero,
            .imagen-hero img {
                width: 100%;
                max-width: none;
            }

            .red-tarjetas {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .pie-pagina {
                padding: 28px 20px;
                margin-top: 40px;
            }

            .contenido-pie {
                flex-direction: column;
                align-items: stretch;
                gap: 24px;
            }

            .contacto-pie {
                align-items: flex-start;
            }

            .cuerdas-derecha {
                width: 260px;
                height: 260px;
                right: -80px;
                bottom: -40px;
            }
        }
    </style>
</head>
<body>
    <header class="barra-navegacion">
        <a href="index.php" class="logotipo">
            <img src="guitarraicon.png" alt="Logo" class="icono-guitarra">
            <span class="texto-logo">We are Strings</span>
        </a>
        
        <nav class="enlaces-nav">
            <a href="index.php" class="activo">Inicio</a>
            <!-- Enlaces protegidos -->
            <a href="productos.php" class="enlace-protegido">Productos</a>
        </nav>

        <div class="acciones-nav">
            <form action="productos.php" style="display: flex; align-items: center; gap: 8px;">
                <input type="text" name="q" placeholder="Buscar..." class="input-buscar" required>
                <button type="submit" class="boton-buscar">🔍</button>
            </form>

            <?php if ($es_administrador): ?>
                <a href="admin_crud.php" class="enlace-crud">Volver al CRUD</a>
            <?php endif; ?>
            
            <a href="<?php echo $enlace_usuario; ?>" class="enlace-usuario" title="<?php echo isset($_SESSION['usuario']) ? 'Ver mi perfil' : 'Iniciar sesión / Registro'; ?>">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                </svg>
            </a>
        </div>
    </header>

    <main class="contenedor-principal">
        <section class="seccion-hero">
            <div class="texto-hero">
                <h1>We are Strings</h1>
                <p>Cuida, conecta y comparte. Todo lo que un músico de cuerda necesita, en un solo lugar.</p>
              
                <a href="quienessomoss.html" class="boton-principal">¿Quiénes Somos? →</a>
            </div>
            <div class="imagen-hero">
                <img src="instrumentos.png" alt="Guitarras e instrumentos">
            </div>   
        </section>

        <section class="red-tarjetas">
            <a href="mis_instrumentos.html" class="tarjeta enlace-protegido">
                <img src="Cuida tus.png" alt="Cuida tu instrumento" class="img-tarjeta">
                <h3>Cuida tu instrumento</h3>
                <p>Registra, mantén y da seguimiento a tu equipo.</p>
            </a>
            <a href="comunidad.html" class="tarjeta enlace-protegido">
                <div class="icono-tarjeta icono-verde">🎵</div>
                <h3>Conecta con otros músicos</h3>
                <p>Comparte, aprende y forma parte de la comunidad.</p>
            </a>
            <a href="consejos.html" class="tarjeta enlace-protegido">
                <div class="icono-tarjeta icono-rosa">📚</div>
                <h3>Accede a consejos y guías</h3>
                <p>Tutoriales, tips y recomendaciones.</p>
            </a>
        </section>
    </main>

    <footer class="pie-pagina">
        <div class="contenido-pie">
            <div class="info-desarrolladores">
                <h4>Desarrollado por:</h4>
                <ol class="lista-desarrolladores">
                    <li>Dylan May Cuapanteca</li>
                    <li>Naydelin Yudiletd Romero Pérez</li>
                    <li>Jesús Martín Zárate Muñoz</li>
                </ol>
                <p class="subtitulo-escuela">CBTis No. 3 — We are Strings Somos Cuerdas</p>
            </div>
            
            <div class="contacto-pie">
                <a href="contacto.html" class="enlace-contacto">
                    ✉️ contacto@wearestrings.com
                </a>
                <a href="https://www.instagram.com/wearestrings_?psln=MTg5cHRrMDgzMGFjNA==" target="_blank" class="enlace-instagram">
                    <img src="instagram.png" alt="Instagram" class="icono-social" onerror="this.style.display='none'">
                    Instagram
                </a>
            </div>
        </div>
    </footer>

    <div class="modal-acceso" id="modalAcceso" role="dialog" aria-modal="true" aria-labelledby="tituloModal">
        <div class="contenido-modal">
            <h2 id="tituloModal">Acceso restringido</h2>
            <p>Debes registrarte o iniciar sesión primero para acceder a esta opción.</p>
            <button type="button" class="boton-modal" id="cerrarModal">Entendido</button>
        </div>
    </div>

    <script>
        const usuarioAutenticado = <?php echo $usuario_autenticado; ?>;
        const enlacesProtegidos = document.querySelectorAll('.enlace-protegido');
        const modalAcceso = document.getElementById('modalAcceso');
        const cerrarModal = document.getElementById('cerrarModal');

        enlacesProtegidos.forEach(enlace => {
            enlace.addEventListener('click', function(evento) {
                if (!usuarioAutenticado) {
                    evento.preventDefault();
                    modalAcceso.classList.add('visible');
                    cerrarModal.focus();
                    return;
                }

                if (!usuarioAutenticado) {
                    evento.preventDefault();
                    alert('⚠️ Debes registrarte o iniciar sesión primero para acceder a esta opción.');
                    window.location.href = 'login.html';
                }
            });
        });

        function ocultarModal() {
            modalAcceso.classList.remove('visible');
        }

        cerrarModal.addEventListener('click', function() {
            ocultarModal();
            window.location.href = 'login.html';
        });
        modalAcceso.addEventListener('click', function(evento) {
            if (evento.target === modalAcceso) {
                ocultarModal();
            }
        });
        document.addEventListener('keydown', function(evento) {
            if (evento.key === 'Escape') {
                ocultarModal();
            }
        });
    </script>
</body>
</html>
