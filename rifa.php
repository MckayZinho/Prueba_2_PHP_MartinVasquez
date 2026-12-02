
<?php

session_start();

require_once __DIR__ . '/includes/conexion_datos.php';

if (($_SESSION['web_autenticado'] ?? false) !== true) {
    header('Location: index.php');
    exit;
}

if (
    ($_SESSION['rol'] ?? '') !== 'comprador'
    || empty($_SESSION['web_usuario'])
    || empty($_SESSION['compra_activa'])
    || !isset($_SESSION['cantidad_comprada'])
    || !isset($_SESSION['solicitud_id'])
) {
    header('Location: panel.php');
    exit;
}

$usuarioActual = (string) $_SESSION['web_usuario'];
$idSolicitud = (int) $_SESSION['solicitud_id'];
$cantidadComprada = (int) $_SESSION['cantidad_comprada'];

if (
    $idSolicitud < 1
    || $cantidadComprada < 1
    || $cantidadComprada > 100
) {
    header('Location: compra.php');
    exit;
}

function leerJsonRifa(string $archivo): array
{
    $ruta = __DIR__ . '/datos/' . $archivo;

    if (!is_file($ruta)) {
        return [];
    }

    $contenido = file_get_contents($ruta);

    if ($contenido === false || trim($contenido) === '') {
        return [];
    }

    $datos = decodificarJSON($contenido);

    return is_array($datos) ? $datos : [];
}

function guardarJsonRifa(string $archivo, array $datos): bool
{
    $ruta = __DIR__ . '/datos/' . $archivo;

    $contenido = json_encode(
        array_values($datos),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    if ($contenido === false) {
        return false;
    }

    return file_put_contents($ruta, $contenido, LOCK_EX) !== false;
}

$solicitudes = leerJSON('solicitudes.json');
$indiceSolicitud = null;

foreach ($solicitudes as $indice => $solicitud) {
    if (
        (int) ($solicitud['id'] ?? 0) === $idSolicitud
        && (string) ($solicitud['usuario'] ?? '') === $usuarioActual
    ) {
        $indiceSolicitud = $indice;
        break;
    }
}

if ($indiceSolicitud === null) {
    exit(
        'No se encontró tu solicitud de compra. '
        . 'Vuelve al panel y contacta al administrador si el problema continúa.'
    );
}

$solicitudActual = $solicitudes[$indiceSolicitud];

if ((int) ($solicitudActual['cantidad'] ?? 0) !== $cantidadComprada) {
    exit('La cantidad de la solicitud no coincide con tu compra.');
}

$estadoSolicitud = (string) ($solicitudActual['estado'] ?? '');

if ($estadoSolicitud !== 'pendiente') {
    exit(
        'Esta solicitud ya fue revisada. Estado actual: '
        . htmlspecialchars($estadoSolicitud, ENT_QUOTES, 'UTF-8')
        . '. Vuelve al panel para continuar.'
    );
}

$rutaDatos = __DIR__ . '/datos/numeros_rifa.json';
$rutaBloqueo = __DIR__ . '/datos/numeros_rifa.lock';

if (!is_dir(__DIR__ . '/datos')) {
    exit('No se encuentra la carpeta de datos.');
}

if (!file_exists($rutaDatos)) {
    if (file_put_contents($rutaDatos, '[]', LOCK_EX) === false) {
        exit('No se pudo crear el archivo de reservas.');
    }
}

$numerosGuardados = $solicitudActual['numeros'] ?? [];

if (!is_array($numerosGuardados)) {
    $numerosGuardados = [];
}

$numerosGuardados = array_values(array_unique(array_filter(
    $numerosGuardados,
    static fn($n) =>
        filter_var($n, FILTER_VALIDATE_INT) !== false
        && (int) $n >= 1
        && (int) $n <= 100
)));

if (!isset($_SESSION['numeros_seleccionados'])) {
    $_SESSION['numeros_seleccionados'] = $numerosGuardados;
}

$seleccionados = array_values(array_unique(array_filter(
    $_SESSION['numeros_seleccionados'],
    static fn($n) =>
        filter_var($n, FILTER_VALIDATE_INT) !== false
        && (int) $n >= 1
        && (int) $n <= 100
)));

$_SESSION['numeros_seleccionados'] = $seleccionados;

$mensaje = '';
$tipoMensaje = 'mensaje-error';

$reservas = leerJsonRifa('numeros_rifa.json');

$contenidoReservas = file_get_contents($rutaDatos);

if (
    $contenidoReservas === false
    || !is_array(decodificarJSON($contenidoReservas))
) {
    exit(
        'El archivo de reservas no contiene un JSON válido. '
        . 'No se modificó ningún dato.'
    );
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'seleccionar'
) {
    $numero = filter_input(INPUT_POST, 'numero', FILTER_VALIDATE_INT);

    if (
        $numero === false
        || $numero === null
        || $numero < 1
        || $numero > 100
    ) {
        $mensaje = 'El número seleccionado no es válido.';
    } else {
        $indice = array_search($numero, $seleccionados, true);

        if ($indice !== false) {
            unset($seleccionados[$indice]);
            $_SESSION['numeros_seleccionados'] = array_values($seleccionados);

            header('Location: rifa.php');
            exit;
        }

        $ocupado = false;

        foreach ($reservas as $reserva) {
            if ((int) ($reserva['numero'] ?? 0) === $numero) {
                $ocupado = true;
                break;
            }
        }

        if ($ocupado) {
            $mensaje = 'Ese número ya está reservado oficialmente.';
        } elseif (count($seleccionados) >= $cantidadComprada) {
            $mensaje = 'Ya seleccionaste todos los números de tu compra. Quita uno para elegir otro.';
        } else {
            $seleccionados[] = $numero;
            sort($seleccionados);

            $_SESSION['numeros_seleccionados'] = $seleccionados;

            header('Location: rifa.php');
            exit;
        }
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['accion'] ?? '') === 'reservar'
) {
    $seleccionados = array_values(array_unique(array_map(
        'intval',
        $_SESSION['numeros_seleccionados']
    )));

    sort($seleccionados);

    if (count($seleccionados) !== $cantidadComprada) {
        $mensaje = 'Debes seleccionar exactamente '
            . $cantidadComprada
            . ' números antes de confirmar.';
    } else {
        $bloqueo = fopen($rutaBloqueo, 'c');

        if ($bloqueo === false) {
            $mensaje = 'No se pudo abrir el archivo de bloqueo.';
        } elseif (!flock($bloqueo, LOCK_EX)) {
            fclose($bloqueo);
            $mensaje = 'No se pudo bloquear el sistema. Inténtalo otra vez.';
        } else {
$contenido = file_get_contents($rutaDatos);
            $reservasActuales = decodificarJSON((string) $contenido);

            if (!is_array($reservasActuales)) {
                $mensaje = 'No se pudieron leer las reservas oficiales.';
            } else {
                $ocupados = [];

                foreach ($reservasActuales as $reserva) {
                    if (isset($reserva['numero'])) {
                        $ocupados[] = (int) $reserva['numero'];
                    }
                }

                $conflictos = array_intersect($seleccionados, $ocupados);

                if (count($conflictos) > 0) {
                    $mensaje = 'Algunos números ya fueron reservados oficialmente: '
                        . implode(', ', $conflictos)
                        . '. Quita esos números y elige otros.';
                } else {
$solicitudesActuales = leerJSON('solicitudes.json');
                    $indiceActual = null;

                    foreach ($solicitudesActuales as $indice => $solicitud) {
                        if (
                            (int) ($solicitud['id'] ?? 0) === $idSolicitud
                            && (string) ($solicitud['usuario'] ?? '') === $usuarioActual
                        ) {
                            $indiceActual = $indice;
                            break;
                        }
                    }

                    if ($indiceActual === null) {
                        $mensaje = 'No se encontró la solicitud. No se guardaron los números.';
                    } elseif (
                        ($solicitudesActuales[$indiceActual]['estado'] ?? '')
                        !== 'pendiente'
                    ) {
                        $mensaje = 'La solicitud ya fue revisada y no puede modificarse.';
                    } else {
                        $solicitudesActuales[$indiceActual]['numeros'] = $seleccionados;

                        if (guardarJSON('solicitudes.json', $solicitudesActuales)) {
                            $_SESSION['numeros_seleccionados'] = $seleccionados;

                            $mensaje = '¡Números guardados! Tu solicitud sigue pendiente de revisión. Todavía no están reservados oficialmente.';
                            $tipoMensaje = 'mensaje-exito';
                        } else {
                            $mensaje = 'No se pudieron guardar los números en la solicitud.';
                        }
                    }
                }
            }

            flock($bloqueo, LOCK_UN);
            fclose($bloqueo);
        }
    }
}

$solicitudes = leerJSON('solicitudes.json');

foreach ($solicitudes as $solicitud) {
    if (
        (int) ($solicitud['id'] ?? 0) === $idSolicitud
        && (string) ($solicitud['usuario'] ?? '') === $usuarioActual
    ) {
        $solicitudActual = $solicitud;
        break;
    }
}

$numerosGuardados = $solicitudActual['numeros'] ?? [];

if (!is_array($numerosGuardados)) {
    $numerosGuardados = [];
}

$estadoSolicitud = (string) ($solicitudActual['estado'] ?? 'pendiente');

$contenidoReservas = file_get_contents($rutaDatos);
$reservas = decodificarJSON((string) $contenidoReservas);

if (!is_array($reservas)) {
    exit('No se pueden mostrar las reservas porque el JSON no es válido.');
}

$disponibles = [];

foreach ($reservas as $reserva) {
    $numero = (int) ($reserva['numero'] ?? 0);

    if ($numero >= 1 && $numero <= 100) {
        $disponibles[$numero] = true;
    }
}

$totalElegido = count($seleccionados);
$compraCompleta = $totalElegido === $cantidadComprada;
$precioUnitario = 2000;
$totalPagar = $cantidadComprada * $precioUnitario;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elegir números | La Rifa</title>
    <link rel="stylesheet" href="css/estilos.css">

    <style>
        .leyenda {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin: 20px 0;
        }

        .leyenda span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .color-numero {
            width: 15px;
            height: 15px;
            display: inline-block;
            border-radius: 4px;
            border: 1px solid #ddd;
        }

        .numero-grid {
            display: grid;
            grid-template-columns: repeat(10, minmax(0, 1fr));
            gap: 8px;
            margin: 24px 0;
        }

        .numero-grid form {
            margin: 0;
        }

        .numero {
            width: 100%;
            min-height: 44px;
            border: 1px solid #ddd;
            border-radius: 10px;
            background: white;
            color: #24243a;
            cursor: pointer;
            font-weight: 600;
        }

        .numero.seleccionado {
            background: #5146e5;
            color: white;
            border-color: #5146e5;
        }

        .numero.ocupado {
            background: #e5e5e5;
            color: #777;
            cursor: not-allowed;
        }

        .numero:disabled {
            opacity: 1;
        }

        @media (max-width: 600px) {
            .numero-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>

<header class="navbar">
    <div class="contenedor">
        <a href="panel.php" class="logo">
            <span class="logo-icono">R</span>
            <span>La Rifa</span>
        </a>
    </div>
</header>

<main class="contenedor">

    <section class="panel-cabecera">
        <span class="etiqueta">🎟️ Selección de números</span>
        <h1>Elige tus números</h1>

        <p class="texto-suave">
            Compraste <?= $cantidadComprada ?>
            <?= $cantidadComprada === 1 ? 'número' : 'números' ?>.
            Selecciona exactamente esa cantidad.
        </p>

        <p class="texto-suave">
            Llevas <?= $totalElegido ?> de <?= $cantidadComprada ?> números seleccionados.
        </p>

        <p class="texto-suave">
            Estado de tu solicitud:
            <strong><?= htmlspecialchars($estadoSolicitud, ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
    </section>

    <section class="tarjeta">

        <div class="leyenda">
            <span><i class="color-numero" style="background:#fff"></i> Disponible</span>
            <span><i class="color-numero" style="background:#5146e5"></i> Seleccionado por ti</span>
            <span><i class="color-numero" style="background:#e5e5e5"></i> Reservado oficialmente</span>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div class="mensaje <?= htmlspecialchars($tipoMensaje, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="mensaje">
            Los números que elijas no quedarán reservados oficialmente hasta que el administrador apruebe tu comprobante.
        </div>

        <div class="numero-grid">
            <?php for ($numero = 1; $numero <= 100; $numero++): ?>

                <?php
                $estaSeleccionado = in_array($numero, $seleccionados, true);
                $estaOcupado = isset($disponibles[$numero]);

                $clase = 'numero';

                if ($estaSeleccionado) {
                    $clase .= ' seleccionado';
                } elseif ($estaOcupado) {
                    $clase .= ' ocupado';
                }
                ?>

                <form method="POST" action="rifa.php">
                    <input type="hidden" name="accion" value="seleccionar">
                    <input type="hidden" name="numero" value="<?= $numero ?>">

                    <button
                        type="submit"
                        class="<?= $clase ?>"
                        <?= $estaOcupado ? 'disabled' : '' ?>
                        aria-label="Número <?= $numero ?>"
                    >
                        <?= $numero ?>
                    </button>
                </form>

            <?php endfor; ?>
        </div>

        <p>
            <strong>Números seleccionados:</strong>
            <?= count($seleccionados) > 0
                ? htmlspecialchars(implode(', ', $seleccionados), ENT_QUOTES, 'UTF-8')
                : 'Todavía no has seleccionado números.' ?>
        </p>

        <form method="POST" action="rifa.php">
            <input type="hidden" name="accion" value="reservar">

            <button
                type="submit"
                class="btn btn-ancho"
                <?= !$compraCompleta ? 'disabled' : '' ?>
            >
                Guardar mis números para revisión
            </button>
        </form>

        <div class="mensaje" style="margin-top:20px;">
            Precio por nÃºmero: <strong>$<?= number_format($precioUnitario, 0, ',', '.') ?></strong>
            · Total a pagar: <strong>$<?= number_format($totalPagar, 0, ',', '.') ?></strong>
        </div>

        <p style="margin-top: 20px;">
            <a href="panel.php">← Volver al panel</a>
        </p>

    </section>

</main>

<script>
    document.body.innerHTML = document.body.innerHTML.replace(
        /Precio por [^<:]+:/,
        'Precio por numero:'
    ).replace(
        /[^A-Za-z0-9\s]{1,4}\s*Total a pagar:/,
        '- Total a pagar:'
    );
</script>

<footer class="footer">
    <div class="contenedor">
        <p>La Rifa · Sistema de administración</p>
    </div>
</footer>

</body>
</html>
