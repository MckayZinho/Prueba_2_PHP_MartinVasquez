
<?php

session_start();
require_once __DIR__ . '/includes/conexion_datos.php';


if (($_SESSION['web_autenticado'] ?? false) !== true) {
    header('Location: index.php');
    exit;
}

$rol = $_SESSION['rol'] ?? '';

if ($rol === 'admin') {
    header('Location: admin.php');
    exit;
}

if (!in_array($rol, ['usuario', 'comprador'], true)) {
    header('Location: index.php');
    exit;
}

$usuario = $_SESSION['web_usuario'] ?? 'Usuario';
$premios = leerJSON('premios.json');
$reservas = leerJSON('numeros_rifa.json');
$numerosOcupados = [];

foreach ($reservas as $reserva) {
    $numero = filter_var($reserva['numero'] ?? null, FILTER_VALIDATE_INT);

    if ($numero !== false && $numero >= 1 && $numero <= 100) {
        $numerosOcupados[$numero] = true;
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mi espacio | La Rifa</title>

    <link rel="stylesheet" href="css/estilos.css">

    <style>
        .opciones-panel {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .opcion-panel {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .opcion-panel .btn {
            margin-top: auto;
        }

        .premios-destacados {
            margin: 10px 0 34px;
        }

        .premios-destacados h1 {
            margin-top: 0;
        }

        .premios-destacados-lista {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .premio-destacado {
            overflow: hidden;
            padding: 0;
            position: relative;
            isolation: isolate;
        }

        .premio-destacado .premio-imagen {
            min-height: 150px;
        }

        .premio-foto {
            display: block;
            width: 100%;
            height: 150px;
            object-fit: contain;
            background: #fff;
        }

        .premio-destacado .premio-contenido {
            padding: 20px;
        }

        .numeros-panel {
            margin: 0 0 34px;
        }

        .numeros-panel-cabecera {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .numeros-panel-cabecera h2 {
            margin: 0;
        }

        .leyenda-numeros {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            color: var(--texto-suave);
            font-size: .9rem;
        }

        .leyenda-numeros span::before {
            content: '';
            display: inline-block;
            width: 11px;
            height: 11px;
            margin-right: 5px;
            border-radius: 3px;
            vertical-align: -1px;
        }

        .leyenda-disponible::before { background: #edfff6; border: 1px solid #bcebd6; }
        .leyenda-ocupado::before { background: #fff1f2; border: 1px solid #f3c8cd; }

        .numeros-panel-grid {
            display: grid;
            grid-template-columns: repeat(10, minmax(0, 1fr));
            gap: 8px;
            margin-top: 18px;
        }

        .numero-panel {
            display: grid;
            place-items: center;
            min-height: 42px;
            border: 1px solid #bcebd6;
            border-radius: 9px;
            background: #edfff6;
            color: #16865b;
            font-weight: 750;
        }

        .numero-panel.ocupado {
            border-color: #f3c8cd;
            background: #fff1f2;
            color: #c03948;
        }

        @media (max-width: 520px) {
            .numeros-panel-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

    </style>
</head>

<body>

<header class="navbar">
    <div class="contenedor navbar-interior">
        <a href="panel.php" class="logo">
            <span class="logo-icono">R</span>
            <span>La Rifa</span>
        </a>

        <a href="salir.php" class="btn cerrar-sesion">Cerrar sesión</a>
    </div>
</header>

<main class="contenedor">

    <section class="tarjeta premios-destacados">
        <span class="etiqueta">🏆 Premios de la rifa</span>
        <h1>Conoce los premios</h1>
        <p class="texto-suave">
            Estos son los premios disponibles y su estado actual.
        </p>

        <?php if (empty($premios)): ?>
            <p>No hay premios registrados por el momento.</p>
        <?php else: ?>
            <div class="premios-destacados-lista">
                <?php foreach ($premios as $indice => $premio): ?>
                    <?php
                    $nombrePremio = trim((string)($premio['nombre'] ?? 'Premio sin nombre'));
                    $descripcionPremio = (string)($premio['descripcion'] ?? 'Sin descripción');
                    $estadoPremio = trim((string)($premio['estado'] ?? 'Sin estado'));
                    $entregado = strtolower($estadoPremio) === 'entregado';
                    $nombreNormalizado = strtolower($nombrePremio);
                    $imagenPremio = '';

                    if ($nombreNormalizado === 'notebook') {
                        $imagenPremio = 'img/premios/notebook.jpg';
                    } elseif ($nombreNormalizado === 'audifonos' || $nombreNormalizado === 'audífonos') {
                        $imagenPremio = 'img/premios/audifonos.jpg';
                    } elseif ($nombreNormalizado === 'gift card' || $nombreNormalizado === 'giftcard') {
                        $imagenPremio = 'img/premios/giftcard.png';
                    }
                    ?>
                    <article class="tarjeta premio-tarjeta premio-destacado">
                        <div class="premio-imagen<?= $imagenPremio !== '' ? ' premio-imagen-con-foto' : '' ?>">
                            <?php if ($imagenPremio !== ''): ?>
                                <img class="premio-foto" src="<?= htmlspecialchars($imagenPremio, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($nombrePremio, ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <span class="premio-numero"><?= $indice + 1 ?>°</span>🏆
                            <?php endif; ?>
                        </div>
                        <div class="premio-contenido">
                            <h2><?= htmlspecialchars($nombrePremio, ENT_QUOTES, 'UTF-8') ?></h2>
                            <p><?= htmlspecialchars($descripcionPremio, ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="premio-estado <?= $entregado ? 'entregado' : '' ?>">
                                <?= $entregado ? '✓ Entregado' : htmlspecialchars($estadoPremio, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel-cabecera">
        <span class="etiqueta">Área de participante</span>

        <h1>
            ¡Bienvenido,
            <?= htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8') ?>!
        </h1>

        <p class="texto-suave">
            Desde aquí puedes comprar números, consultar las solicitudes
            y conocer los premios de La Rifa.
        </p>
    </section>

    <section class="opciones-panel">

        <article class="tarjeta opcion-panel">
            <h2>🎟️ Comprar números</h2>

            <p class="texto-suave">
                Indica cuántos números deseas comprar, sigue las
                instrucciones y continúa con la selección de números.
            </p>

            <a href="compra.php" class="btn">
                Comprar números →
            </a>
        </article>

        <article class="tarjeta opcion-panel">
            <h2>📋 Mis solicitudes</h2>

            <p class="texto-suave">
                Consulta el estado de tus solicitudes de participación.
            </p>

            <a href="mis_solicitudes.php" class="btn">
                Ver mis solicitudes →
            </a>
        </article>

    </section>

    <section class="tarjeta numeros-panel">
        <div class="numeros-panel-cabecera">
            <div>
                <h2>Números de la rifa</h2>
                <p class="texto-suave">Estado actualizado de los números reservados.</p>
            </div>
            <div class="leyenda-numeros" aria-label="Leyenda de números">
                <span class="leyenda-disponible">Disponible</span>
                <span class="leyenda-ocupado">Reservado</span>
            </div>
        </div>

        <div class="numeros-panel-grid">
            <?php for ($numero = 1; $numero <= 100; $numero++): ?>
                <?php $ocupado = isset($numerosOcupados[$numero]); ?>
                <span class="numero-panel <?= $ocupado ? 'ocupado' : '' ?>">
                    <?= $numero ?>
                </span>
            <?php endfor; ?>
        </div>
    </section>

</main>

<footer class="footer">
    <div class="contenedor">
        <p>La Rifa · Área de participante</p>
    </div>
</footer>

</body>
</html>

