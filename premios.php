<?php

session_start();

if (($_SESSION['web_autenticado'] ?? false) !== true) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/includes/conexion_datos.php';

$premios = leerJSON('premios.json');
$rol = (string)($_SESSION['rol'] ?? '');
$volver = $rol === 'admin' ? 'admin.php' : 'panel.php';

function escaparPremios(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premios | La Rifa</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        .premios-pagina {
            margin: 40px auto;
        }

        .premios-lista {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 22px;
            margin-top: 24px;
        }

        .premio-card {
            overflow: hidden;
            padding: 0;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .premio-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 40px rgba(39, 31, 76, 0.12);
        }

        .premio-card-imagen {
            display: grid;
            place-items: center;
            min-height: 170px;
            background: #f1efff;
        }

        .premio-card-imagen img {
            display: block;
            width: 100%;
            height: 170px;
            object-fit: contain;
            background: #fff;
        }

        .premio-card-contenido {
            padding: 20px;
        }

        .premio-card-contenido h2 {
            margin-top: 0;
        }
    </style>
</head>
<body>
<header class="navbar">
    <div class="contenedor navbar-interior">
        <a href="<?= escaparPremios($volver) ?>" class="logo">
            <span class="logo-icono">R</span>
            <span>La Rifa</span>
        </a>
        <a href="salir.php" class="btn cerrar-sesion">Cerrar sesión</a>
    </div>
</header>

<main class="contenedor premios-pagina">
    <section class="panel-cabecera">
        <span class="etiqueta">Premios de la rifa</span>
        <h1>Conoce los premios</h1>
        <p class="texto-suave">Estos son los premios disponibles y su estado actual.</p>
    </section>

    <?php if ($premios === []): ?>
        <section class="tarjeta">
            <h2>Todavía no hay premios registrados</h2>
            <p class="texto-suave">Los premios aparecerán aquí cuando sean agregados al sistema.</p>
        </section>
    <?php else: ?>
        <section class="premios-lista">
            <?php foreach ($premios as $indice => $premio): ?>
                <?php
                $nombre = trim((string)($premio['nombre'] ?? 'Premio sin nombre'));
                $descripcion = (string)($premio['descripcion'] ?? 'Sin descripción');
                $estado = trim((string)($premio['estado'] ?? 'Sin estado'));
                $nombreNormalizado = strtolower($nombre);
                $imagen = '';

                if ($nombreNormalizado === 'notebook') {
                    $imagen = 'img/premios/notebook.jpg';
                } elseif ($nombreNormalizado === 'audifonos' || $nombreNormalizado === 'audífonos') {
                    $imagen = 'img/premios/audifonos.jpg';
                } elseif ($nombreNormalizado === 'gift card' || $nombreNormalizado === 'giftcard') {
                    $imagen = 'img/premios/giftcard.png';
                }
                ?>
                <article class="tarjeta premio-card">
                    <div class="premio-card-imagen">
                        <?php if ($imagen !== ''): ?>
                            <img src="<?= escaparPremios($imagen) ?>" alt="<?= escaparPremios($nombre) ?>">
                        <?php else: ?>
                            <span aria-hidden="true" style="font-size:4rem;">🏆</span>
                        <?php endif; ?>
                    </div>
                    <div class="premio-card-contenido">
                        <h2><?= escaparPremios($nombre) ?></h2>
                        <p><?= escaparPremios($descripcion) ?></p>
                        <span class="etiqueta"><?= escaparPremios($estado) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <p style="margin-top:24px;"><a href="<?= escaparPremios($volver) ?>">← Volver</a></p>
</main>
</body>
</html>
