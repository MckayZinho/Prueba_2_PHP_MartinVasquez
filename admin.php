
<?php

session_start();
require_once __DIR__ . '/includes/conexion_datos.php';


if (
    ($_SESSION['web_autenticado'] ?? false) !== true
    || ($_SESSION['rol'] ?? '') !== 'admin'
) {
    header('Location: index.php');
    exit;
}

$usuario = $_SESSION['web_usuario'] ?? 'Administrador';
$mensaje = '';
$error = '';
$seccion = $_GET['seccion'] ?? 'solicitudes';

if (!in_array($seccion, ['solicitudes', 'reservas'], true)) {
    $seccion = 'solicitudes';
}

if (empty($_SESSION['token_admin'])) {
    $_SESSION['token_admin'] = bin2hex(random_bytes(32));
}

$tokenAdmin = $_SESSION['token_admin'];


function escaparAdmin($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function escribirArchivoAdmin(string $ruta, array $datos): bool
{
    $json = json_encode(
        $datos,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    if ($json === false) {
        return false;
    }

    return file_put_contents($ruta, $json . PHP_EOL, LOCK_EX) !== false;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tokenRecibido = $_POST['token_admin'] ?? '';
    $accion = $_POST['accion'] ?? '';
    $id = filter_input(INPUT_POST, 'solicitud_id', FILTER_VALIDATE_INT);

    if (
        !is_string($tokenRecibido)
        || !hash_equals($tokenAdmin, $tokenRecibido)
    ) {
        $error = 'La sesión del formulario no es válida. Recarga la página e inténtalo de nuevo.';

    } elseif ($accion === 'aprobar' || $accion === 'rechazar') {

        if (!$id || $id < 1) {
            $error = 'No se recibió un identificador válido de solicitud.';

        } else {

            $rutaSolicitudes = __DIR__ . '/datos/solicitudes.json';
            $rutaReservas = __DIR__ . '/datos/numeros_rifa.json';
            $rutaBloqueo = __DIR__ . '/datos/numeros_rifa.lock';
            $rutaParticipantes = __DIR__ . '/datos/participantes.json';
            $rutaUsuarios = __DIR__ . '/datos/usuarios.json';

            if (!is_file($rutaSolicitudes)) {
                $error = 'No existe datos/solicitudes.json.';

            } elseif ($accion === 'rechazar') {

                $solicitudes = leerJSON('solicitudes.json');
                $indice = null;

                foreach ($solicitudes as $i => $solicitud) {
                    if ((int)($solicitud['id'] ?? 0) === $id) {
                        $indice = $i;
                        break;
                    }
                }

                if ($indice === null) {
                    $error = 'No se encontró la solicitud #' . $id . '.';

                } elseif (($solicitudes[$indice]['estado'] ?? '') !== 'pendiente') {
                    $error = 'Esta solicitud ya fue revisada.';

                } else {
                    $solicitudes[$indice]['estado'] = 'rechazada';
                    $solicitudes[$indice]['fecha_revision'] = date('Y-m-d H:i:s');

                    if (guardarJSON('solicitudes.json', $solicitudes)) {
                        $mensaje = 'Solicitud #' . $id . ' rechazada correctamente.';
                    } else {
                        $error = 'No se pudo guardar el rechazo en solicitudes.json.';
                    }
                }

            } else {


                if (!is_file($rutaReservas) || !is_file($rutaParticipantes) || !is_file($rutaUsuarios)) {
                    $error = 'Falta un archivo de datos. No se modificaron los datos.';

                } else {

                    $bloqueo = fopen($rutaBloqueo, 'c');

                    if ($bloqueo === false) {
                        $error = 'No se pudo abrir el archivo de bloqueo.';

                    } elseif (!flock($bloqueo, LOCK_EX)) {
                        $error = 'No se pudieron bloquear las reservas.';
                        fclose($bloqueo);

                    } else {

                        $contenidoSolicitudes = file_get_contents($rutaSolicitudes);
                        $contenidoReservas = file_get_contents($rutaReservas);
                        $contenidoParticipantes = file_get_contents($rutaParticipantes);
                        $contenidoUsuarios = file_get_contents($rutaUsuarios);

                        $solicitudes = decodificarJSON((string)$contenidoSolicitudes);
                        $reservas = decodificarJSON((string)$contenidoReservas);
                        $participantes = decodificarJSON((string)$contenidoParticipantes);
                        $usuarios = decodificarJSON((string)$contenidoUsuarios);

                        if (
                            !is_array($solicitudes)
                            || !is_array($reservas)
                            || !is_array($participantes)
                            || !is_array($usuarios)
                        ) {
                            $error = 'Uno de los archivos JSON no contiene datos válidos.';

                        } else {

                            $indice = null;

                            foreach ($solicitudes as $i => $solicitudEncontrada) {
                                if ((int)($solicitudEncontrada['id'] ?? 0) === $id) {
                                    $indice = $i;
                                    break;
                                }
                            }

                            if ($indice === null) {
                                $error = 'No se encontró la solicitud #' . $id . '.';

                            } elseif (($solicitudes[$indice]['estado'] ?? '') !== 'pendiente') {
                                $error = 'Esta solicitud ya fue revisada.';

                            } else {

                                $solicitud = $solicitudes[$indice];
                                $numeros = $solicitud['numeros'] ?? [];
                                $cantidad = (int)($solicitud['cantidad'] ?? 0);

                                if (!is_array($numeros)) {
                                    $numeros = [];
                                }

                                if ($cantidad < 1 || count($numeros) !== $cantidad) {
                                    $error = 'No se puede aprobar la solicitud #' . $id
                                        . ': tiene ' . count($numeros)
                                        . ' número(s) guardado(s), pero necesita ' . $cantidad
                                        . '. El comprador debe seleccionar sus números y guardarlos para revisión.';

                                } else {

                                    $numerosValidos = [];
                                    $valido = true;

                                    foreach ($numeros as $numero) {
                                        if (
                                            !is_int($numero)
                                            && !(is_string($numero) && ctype_digit($numero))
                                        ) {
                                            $valido = false;
                                            break;
                                        }

                                        $numero = (int)$numero;

                                        if ($numero < 1 || $numero > 100) {
                                            $valido = false;
                                            break;
                                        }

                                        $numerosValidos[] = $numero;
                                    }

                                    if (
                                        !$valido
                                        || count(array_unique($numerosValidos)) !== count($numerosValidos)
                                    ) {
                                        $error = 'Los números seleccionados no son válidos o están repetidos.';

                                    } else {

                                        $ocupados = [];

                                        foreach ($reservas as $reserva) {
                                            if (isset($reserva['numero'])) {
                                                $ocupados[] = (int)$reserva['numero'];
                                            }
                                        }

                                        $conflictos = array_values(
                                            array_intersect($numerosValidos, $ocupados)
                                        );

                                        if (count($conflictos) > 0) {
                                            $error = 'No se puede aprobar porque estos números ya están reservados: '
                                                . implode(', ', $conflictos)
                                                . '. Resuelve el conflicto antes de aprobar.';

                                        } else {

                                            $reservasNuevas = $reservas;

                                            foreach ($numerosValidos as $numero) {
                                                $reservasNuevas[] = [
                                                    'numero' => $numero,
                                                    'token' => 'solicitud_' . $id
                                                ];
                                            }

                                            $participantesNuevos = $participantes;
                                            $siguienteId = 1;

                                            foreach ($participantes as $participante) {
                                                $siguienteId = max(
                                                    $siguienteId,
                                                    (int)($participante['id'] ?? 0) + 1
                                                );
                                            }

                                            $indicePosibleComprador = null;

                                            foreach ($participantesNuevos as $indiceParticipante => $participante) {
                                                if (
                                                    (string)($participante['usuario'] ?? '')
                                                    === (string)($solicitud['usuario'] ?? '')
                                                    && ($participante['categoria'] ?? '') === 'posible comprador'
                                                ) {
                                                    $indicePosibleComprador = $indiceParticipante;
                                                    break;
                                                }
                                            }

                                            foreach ($numerosValidos as $numero) {
                                                $datosParticipante = [
                                                    'nombre' => (string)($solicitud['nombre'] ?? ''),
                                                    'apellido' => (string)($solicitud['apellido'] ?? ''),
                                                    'ciudad' => (string)($solicitud['ciudad'] ?? ''),
                                                    'usuario' => (string)($solicitud['usuario'] ?? ''),
                                                    'usuario_id' => (int)($solicitud['usuario_id'] ?? 0),
                                                    'solicitud_id' => $id,
                                                    'numero_rifa' => $numero,
                                                    'categoria' => 'comprador'
                                                ];

                                                if ($indicePosibleComprador !== null) {
                                                    $participantesNuevos[$indicePosibleComprador] = array_merge(
                                                        $participantesNuevos[$indicePosibleComprador],
                                                        $datosParticipante
                                                    );
                                                    $indicePosibleComprador = null;
                                                } else {
                                                    $participantesNuevos[] = array_merge(
                                                        ['id' => $siguienteId++],
                                                        $datosParticipante
                                                    );
                                                }
                                            }

                                            // Aprobar una compra no debe borrar la cuenta: solo
                                            // cambia su categoría para conservar el acceso.
                                            $usuariosNuevos = $usuarios;
                                            foreach ($usuariosNuevos as &$cuenta) {
                                                if (
                                                    strcasecmp(
                                                        (string)($cuenta['usuario'] ?? ''),
                                                        (string)($solicitud['usuario'] ?? '')
                                                    ) === 0
                                                ) {
                                                    $cuenta['categoria'] = 'comprador';
                                                }
                                            }
                                            unset($cuenta);

                                            $solicitudesNuevas = $solicitudes;
                                            $solicitudesNuevas[$indice]['estado'] = 'aprobada';
                                            $solicitudesNuevas[$indice]['fecha_revision'] = date('Y-m-d H:i:s');

                                            $reservasGuardadas = escribirArchivoAdmin(
                                                $rutaReservas,
                                                $reservasNuevas
                                            );

                                            $participantesGuardados = false;
                                            $usuariosGuardados = false;
                                            $solicitudesGuardadas = false;

                                            if ($reservasGuardadas) {
                                                $participantesGuardados = escribirArchivoAdmin(
                                                    $rutaParticipantes,
                                                    $participantesNuevos
                                                );
                                            }

                                            if ($reservasGuardadas && $participantesGuardados) {
                                                $usuariosGuardados = escribirArchivoAdmin(
                                                    $rutaUsuarios,
                                                    $usuariosNuevos
                                                );
                                            }

                                            if ($reservasGuardadas && $participantesGuardados && $usuariosGuardados) {
                                                $solicitudesGuardadas = escribirArchivoAdmin(
                                                    $rutaSolicitudes,
                                                    $solicitudesNuevas
                                                );
                                            }

                                            if (
                                                $reservasGuardadas
                                                && $participantesGuardados
                                                && $usuariosGuardados
                                                && $solicitudesGuardadas
                                            ) {
                                                $mensaje = '¡Solicitud #' . $id
                                                    . ' aprobada correctamente! Los números quedaron registrados.';

                                            } else {

                                                if ($reservasGuardadas) {
                                                    file_put_contents(
                                                        $rutaReservas,
                                                        (string)$contenidoReservas,
                                                        LOCK_EX
                                                    );
                                                }

                                                if ($participantesGuardados) {
                                                    file_put_contents(
                                                        $rutaParticipantes,
                                                        (string)$contenidoParticipantes,
                                                        LOCK_EX
                                                    );
                                                }

                                                if ($usuariosGuardados) {
                                                    file_put_contents(
                                                        $rutaUsuarios,
                                                        (string)$contenidoUsuarios,
                                                        LOCK_EX
                                                    );
                                                }

                                                if ($reservasGuardadas && $participantesGuardados) {
                                                    file_put_contents(
                                                        $rutaSolicitudes,
                                                        (string)$contenidoSolicitudes,
                                                        LOCK_EX
                                                    );
                                                }

                                                $error = 'No se pudieron guardar todos los archivos. Se intentó restaurar los datos anteriores. Revisa los JSON antes de volver a intentarlo.';
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        flock($bloqueo, LOCK_UN);
                        fclose($bloqueo);
                    }
                }
            }
        }

    } else {
        $error = 'La acción recibida no es válida.';
    }
}


$solicitudes = leerJSON('solicitudes.json');

if (!is_array($solicitudes)) {
    $solicitudes = [];
    $error = $error ?: 'No se pudieron leer las solicitudes.';
}

usort($solicitudes, function ($a, $b) {
    return strcmp(
        (string)($b['fecha'] ?? ''),
        (string)($a['fecha'] ?? '')
    );
});

$reservas = leerJSON('numeros_rifa.json');

if (!is_array($reservas)) {
    $reservas = [];
    $error = $error ?: 'No se pudieron leer los números de la rifa.';
}

$numerosOcupados = [];

foreach ($reservas as $reserva) {
    if (isset($reserva['numero'])) {
        $numero = filter_var($reserva['numero'], FILTER_VALIDATE_INT);

        if ($numero !== false && $numero >= 1 && $numero <= 100) {
            $numerosOcupados[$numero] = $reserva;
        }
    }
}

$totalOcupados = count($numerosOcupados);
$totalDisponibles = 100 - $totalOcupados;


$participantes = leerJSON('participantes.json');

if (!is_array($participantes)) {
    $participantes = [];
}

usort($participantes, function ($a, $b) {
    return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
});

$usuarios = leerJSON('usuarios.json');
$totalPendientes = 0;
$totalAprobadas = 0;
$totalRechazadas = 0;
$montoAprobado = 0;

foreach ($solicitudes as $solicitud) {
    $estadoSolicitud = strtolower((string)($solicitud['estado'] ?? 'pendiente'));

    if ($estadoSolicitud === 'aprobada') {
        $totalAprobadas++;
        $montoAprobado += (int)($solicitud['total'] ?? 0);
    } elseif ($estadoSolicitud === 'rechazada') {
        $totalRechazadas++;
    } else {
        $totalPendientes++;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administración | La Rifa</title>

    <link rel="stylesheet" href="css/estilos.css">

    <style>
        .solicitud-admin {
            border: 1px solid #d7dce2;
            border-radius: 10px;
            margin: 10px 0;
            overflow: hidden;
            background: #fff;
        }

        .estadisticas-admin {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 16px;
            margin: 0 0 28px;
        }

        .estadistica-admin {
            padding: 18px;
            border: 1px solid var(--borde);
            border-radius: 16px;
            background: #fff;
            box-shadow: var(--sombra);
        }

        .estadistica-admin span {
            display: block;
            color: var(--texto-suave);
            font-size: .88rem;
        }

        .estadistica-admin strong {
            display: block;
            margin-top: 5px;
            color: var(--primario);
            font-size: 1.65rem;
        }

        .resumen-solicitud {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 15px;
            cursor: pointer;
            list-style: none;
        }

        .resumen-solicitud::-webkit-details-marker {
            display: none;
        }

        .resumen-solicitud:hover {
            background: #f5f7fa;
        }

        .indicador-abrir {
            margin-left: auto;
            color: #555;
        }

        .contenido-solicitud {
            padding: 15px;
            border-top: 1px solid #e5e7eb;
            overflow-wrap: anywhere;
        }

        .comprobante-admin {
            display: block;
            max-width: 100%;
            max-height: 350px;
            object-fit: contain;
            margin: 12px 0;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .estado-pendiente {
            color: #8a5700;
            font-weight: bold;
        }

        .estado-aprobada {
            color: #187044;
            font-weight: bold;
        }

        .estado-rechazada {
            color: #b42318;
            font-weight: bold;
        }

        .acciones-admin {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-rechazar {
            background: #b42318;
            color: white;
        }

        .mensaje {
            padding: 12px 15px;
            margin: 15px 0;
            border-radius: 8px;
        }

        .mensaje-exito {
            background: #e7f7ed;
            color: #17663a;
        }

        .mensaje-error {
            background: #fdebea;
            color: #a11b1b;
        }

        button:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .resumen-numeros {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin: 20px 0;
        }

        .resumen-numero {
            border: 1px solid #eeeaf2;
            border-radius: 14px;
            padding: 16px;
            background: #fff;
        }

        .resumen-numero strong {
            display: block;
            font-size: 1.8rem;
            margin-top: 5px;
        }

        .leyenda-numeros {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin: 20px 0;
        }

        .leyenda-item {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .punto-leyenda {
            width: 14px;
            height: 14px;
            border-radius: 4px;
            display: inline-block;
        }

        .punto-disponible {
            background: #dcfce7;
            border: 1px solid #16a34a;
        }

        .punto-ocupado {
            background: #fee2e2;
            border: 1px solid #dc2626;
        }

        .cuadricula-numeros {
            display: grid;
            grid-template-columns: repeat(10, minmax(0, 1fr));
            gap: 8px;
            margin: 20px 0;
        }

        .numero-rifa {
            min-width: 0;
            aspect-ratio: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: clamp(.75rem, 2vw, 1rem);
            font-weight: 700;
            text-decoration: none;
            border: 1px solid transparent;
            overflow: hidden;
        }

        .numero-disponible {
            background: #dcfce7;
            color: #166534;
            border-color: #86efac;
        }

        .numero-ocupado {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5;
        }

        .numero-rifa small {
            font-size: .65rem;
            font-weight: 500;
            margin-top: 3px;
        }

        .numero-ocupado:hover {
            background: #fecaca;
        }

        .numero-disponible:hover {
            background: #bbf7d0;
        }

        .aviso-cuadricula {
            padding: 14px;
            border-radius: 10px;
            background: #f5f3ff;
            margin: 15px 0;
        }


        .tarjetas-admin {
            display: flex;
            justify-content: center;
            align-items: stretch;
            gap: 24px;
            flex-wrap: wrap;
            margin: 30px auto;
            max-width: 1100px;
        }

        .tarjeta-admin-enlace {
            flex: 1;
            min-width: 240px;
            max-width: 350px;
        }


        .tarjeta-participantes {
            flex: 1;
            min-width: 240px;
            max-width: 350px;
        }

        .tarjeta-participantes[open] {
            flex-basis: 100%;
            max-width: 100%;
        }

        .tarjeta-participantes > summary {
            cursor: pointer;
            list-style: none;
        }

        .tarjeta-participantes > summary::-webkit-details-marker {
            display: none;
        }

        .tarjeta-participantes > summary h2 {
            margin-top: 0;
        }

        .lista-participantes {
            margin-top: 20px;
            overflow-x: auto;
        }

        .tabla-participantes {
            width: 100%;
            min-width: 700px;
            border-collapse: collapse;
        }

        .tabla-participantes th,
        .tabla-participantes td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: middle;
        }

        .tabla-participantes th {
            background: #f5f7fa;
        }

        .formulario-participante {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .formulario-participante input {
            box-sizing: border-box;
            width: 145px;
            max-width: 100%;
            padding: 9px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
        }

        .resultado-participante {
            margin-top: 12px;
            font-weight: bold;
        }

        .resultado-participante.exito {
            color: #187044;
        }

        .resultado-participante.fallo {
            color: #b42318;
        }

        .tarjeta-participantes .tabla-participantes button {
            white-space: nowrap;
        }

        @media (max-width: 600px) {
            .tarjeta-participantes,
            .tarjeta-participantes[open] {
                min-width: 100%;
                box-sizing: border-box;
            }
        }

        @media (max-width: 520px) {
            .cuadricula-numeros {
                gap: 4px;
            }

            .numero-rifa {
                border-radius: 6px;
            }

            .numero-rifa small {
                font-size: .55rem;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="contenedor navbar-interior">
        <a href="admin.php" class="logo">
            <span class="logo-icono">R</span>
            <span>La Rifa</span>
        </a>

        <a href="salir.php" class="btn cerrar-sesion">Cerrar sesión</a>
    </div>
</header>

<main class="contenedor">

    <section class="panel-cabecera">
        <span class="etiqueta">Área privada</span>

        <h1>Panel de administración</h1>

        <p class="texto-suave">
            Bienvenido, <?= escaparAdmin($usuario) ?>.
        </p>
    </section>

    <?php if ($mensaje !== ''): ?>
        <div class="mensaje mensaje-exito" role="status">
            <?= escaparAdmin($mensaje) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="mensaje mensaje-error" role="alert">
            <?= escaparAdmin($error) ?>
        </div>
    <?php endif; ?>

    <section class="estadisticas-admin" aria-label="Resumen estadístico">
        <div class="estadistica-admin">
            <span>Usuarios registrados</span>
            <strong><?= count($usuarios) ?></strong>
        </div>
        <div class="estadistica-admin">
            <span>Participantes</span>
            <strong><?= count($participantes) ?></strong>
        </div>
        <div class="estadistica-admin">
            <span>Solicitudes pendientes</span>
            <strong><?= $totalPendientes ?></strong>
        </div>
        <div class="estadistica-admin">
            <span>Solicitudes aprobadas</span>
            <strong><?= $totalAprobadas ?></strong>
        </div>
        <div class="estadistica-admin">
            <span>Solicitudes rechazadas</span>
            <strong><?= $totalRechazadas ?></strong>
        </div>
        <div class="estadistica-admin">
            <span>Números reservados</span>
            <strong><?= $totalOcupados ?>/100</strong>
        </div>
        <div class="estadistica-admin">
            <span>Total aprobado</span>
            <strong>$<?= number_format($montoAprobado, 0, ',', '.') ?></strong>
        </div>
    </section>

    <?php if ($seccion === 'reservas'): ?>


        <section class="tarjeta">
            <h2>🎟️ Estado de los números</h2>

            <p class="texto-suave">
                Consulta los 100 números y revisa cuáles están ocupados o disponibles.
            </p>

            <div class="resumen-numeros">
                <div class="resumen-numero">
                    <span>🔢 Total de números</span>
                    <strong>100</strong>
                </div>

                <div class="resumen-numero">
                    <span>🔴 Ocupados</span>
                    <strong><?= $totalOcupados ?></strong>
                </div>

                <div class="resumen-numero">
                    <span>🟢 Disponibles</span>
                    <strong><?= $totalDisponibles ?></strong>
                </div>
            </div>

            <div class="leyenda-numeros">
                <span class="leyenda-item">
                    <span class="punto-leyenda punto-disponible"></span>
                    Disponible
                </span>

                <span class="leyenda-item">
                    <span class="punto-leyenda punto-ocupado"></span>
                    Ocupado
                </span>
            </div>

            <div class="cuadricula-numeros">
                <?php for ($numero = 1; $numero <= 100; $numero++): ?>
                    <?php $ocupado = isset($numerosOcupados[$numero]); ?>

                    <div
                        class="numero-rifa <?= $ocupado ? 'numero-ocupado' : 'numero-disponible' ?>"
                        title="<?= $ocupado ? 'Número ' . $numero . ': ocupado' : 'Número ' . $numero . ': disponible' ?>"
                    >
                        <span><?= $numero ?></span>
                        <small><?= $ocupado ? 'Ocupado' : 'Libre' ?></small>
                    </div>
                <?php endfor; ?>
            </div>

            <a href="admin.php" class="btn">← Volver al panel</a>
        </section>

    <?php else: ?>


        <section class="tarjeta" id="comprobantes">
            <h2>📁 Comprobantes y solicitudes</h2>

            <p class="texto-suave">
                Pulsa una solicitud para abrirla y revisar sus detalles.
            </p>

            <?php if (count($solicitudes) === 0): ?>
                <p>No hay solicitudes registradas todavía.</p>
            <?php else: ?>

                <?php foreach ($solicitudes as $solicitud): ?>
                    <?php
                        $estado = (string)($solicitud['estado'] ?? 'pendiente');

                        $claseEstado = match ($estado) {
                            'aprobada' => 'estado-aprobada',
                            'rechazada' => 'estado-rechazada',
                            default => 'estado-pendiente'
                        };

                        $archivo = basename((string)($solicitud['comprobante'] ?? ''));
                        $rutaImagen = __DIR__ . '/comprobantes/' . $archivo;
                        $numeros = $solicitud['numeros'] ?? [];

                        if (!is_array($numeros)) {
                            $numeros = [];
                        }

                        $nombreCompleto = trim(
                            (string)($solicitud['nombre'] ?? '')
                            . ' '
                            . (string)($solicitud['apellido'] ?? '')
                        );
                    ?>

                    <details class="solicitud-admin">
                        <summary class="resumen-solicitud">

                            <strong>
                                Solicitud #<?= (int)($solicitud['id'] ?? 0) ?>
                                —
                                <?= escaparAdmin(
                                    $nombreCompleto !== ''
                                        ? $nombreCompleto
                                        : ($solicitud['usuario'] ?? 'Comprador')
                                ) ?>
                            </strong>

                            <span class="<?= escaparAdmin($claseEstado) ?>">
                                <?= escaparAdmin(ucfirst($estado)) ?>
                            </span>

                            <span class="indicador-abrir">Ver detalles ▾</span>
                        </summary>

                        <div class="contenido-solicitud">

                            <p>
                                <strong>Nombre:</strong>
                                <?= escaparAdmin($solicitud['nombre'] ?? '') ?>
                            </p>

                            <p>
                                <strong>Apellido:</strong>
                                <?= escaparAdmin($solicitud['apellido'] ?? '') ?>
                            </p>

                            <p>
                                <strong>Usuario:</strong>
                                <?= escaparAdmin($solicitud['usuario'] ?? '') ?>
                            </p>

                            <p>
                                <strong>Cantidad:</strong>
                                <?= (int)($solicitud['cantidad'] ?? 0) ?> número(s)
                            </p>

                            <p>
                                <strong>Monto:</strong>
                                $<?= number_format(
                                    (int)($solicitud['total'] ?? 0),
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </p>

                            <p>
                                <strong>Fecha:</strong>
                                <?= escaparAdmin($solicitud['fecha'] ?? 'No registrada') ?>
                            </p>

                            <p>
                                <strong>Números seleccionados:</strong>

                                <?php if (count($numeros) > 0): ?>
                                    <?= escaparAdmin(implode(', ', array_map('strval', $numeros))) ?>
                                <?php else: ?>
                                    Todavía no selecciona sus números.
                                <?php endif; ?>
                            </p>

                            <h4>Comprobante de pago</h4>

                            <?php if ($archivo !== '' && is_file($rutaImagen)): ?>
                                <?php
                                    $extension = strtolower(
                                        pathinfo($archivo, PATHINFO_EXTENSION)
                                    );

                                    $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                                ?>

                                <?php if (in_array($extension, $permitidas, true)): ?>
                                    <a
                                        href="<?= escaparAdmin('comprobantes/' . rawurlencode($archivo)) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <img
                                            class="comprobante-admin"
                                            src="<?= escaparAdmin('comprobantes/' . rawurlencode($archivo)) ?>"
                                            alt="Comprobante de pago"
                                            loading="lazy"
                                        >
                                    </a>
                                <?php else: ?>
                                    <p>Formato de comprobante no compatible.</p>
                                <?php endif; ?>

                            <?php else: ?>
                                <p>No se encontró el archivo del comprobante.</p>
                            <?php endif; ?>

                            <?php if ($estado === 'pendiente'): ?>

                                <div class="acciones-admin">

                                    <form
                                        method="POST"
                                        action="admin.php#comprobantes"
                                        onsubmit="return confirm('¿Confirmas la aprobación de esta solicitud?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="token_admin"
                                            value="<?= escaparAdmin($tokenAdmin) ?>"
                                        >

                                        <input type="hidden" name="accion" value="aprobar">

                                        <input
                                            type="hidden"
                                            name="solicitud_id"
                                            value="<?= (int)($solicitud['id'] ?? 0) ?>"
                                        >

                                        <button type="submit" class="btn">
                                            Aprobar solicitud
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="admin.php#comprobantes"
                                        onsubmit="return confirm('¿Seguro que quieres rechazar esta solicitud?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="token_admin"
                                            value="<?= escaparAdmin($tokenAdmin) ?>"
                                        >

                                        <input type="hidden" name="accion" value="rechazar">

                                        <input
                                            type="hidden"
                                            name="solicitud_id"
                                            value="<?= (int)($solicitud['id'] ?? 0) ?>"
                                        >

                                        <button type="submit" class="btn btn-rechazar">
                                            Rechazar solicitud
                                        </button>
                                    </form>

                                </div>

                            <?php elseif (!empty($solicitud['fecha_revision'])): ?>

                                <p>
                                    <strong>Fecha de revisión:</strong>
                                    <?= escaparAdmin($solicitud['fecha_revision']) ?>
                                </p>

                            <?php endif; ?>

                        </div>
                    </details>

                <?php endforeach; ?>

            <?php endif; ?>
        </section>


        <section class="tarjetas-admin">

            <article class="tarjeta tarjeta-admin-enlace">
                <h2>🎟️ Reservas</h2>

                <p class="texto-suave">
                    Revisa la cuadrícula de números ocupados y disponibles.
                </p>

                <a href="admin.php?seccion=reservas" class="btn">
                    Ver números
                </a>
            </article>

            <article class="tarjeta tarjeta-admin-enlace">
                <h2>Buscar participantes</h2>

                <p class="texto-suave">
                    Busca participantes por nombre, apellido y ciudad.
                </p>

                <a href="buscar.php" class="btn">Buscar participantes</a>
            </article>

            <details class="tarjeta tarjeta-participantes">

                <summary>
                    <h2>👥 Actualizar participantes</h2>

                    <p class="texto-suave">
                        Consulta a las personas inscritas y modifica sus datos.
                    </p>

                    <span class="btn">Abrir / cerrar listado</span>
                </summary>

                <div class="lista-participantes">

                    <h3>Listado de participantes</h3>

                    <p class="texto-suave">
                        Total de registros: <?= count($participantes) ?>.
                        Puedes modificar el nombre y apellido de cada participante.
                    </p>

                    <div
                        id="mensaje-participantes"
                        class="resultado-participante"
                        role="status"
                        aria-live="polite"
                    ></div>

                    <?php if (count($participantes) === 0): ?>

                        <p>
                            Todavía no hay participantes registrados.
                            Cuando se aprueben solicitudes, aparecerán aquí.
                        </p>

                    <?php else: ?>

                        <table class="tabla-participantes">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Número de rifa</th>
                                    <th>Nombre, apellido y ciudad</th>
                                    <th>CategorÃ­a</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($participantes as $participante): ?>

                                    <?php
                                        $idParticipante = (int)($participante['id'] ?? 0);
                                        $nombreParticipante = (string)($participante['nombre'] ?? '');
                                        $apellidoParticipante = (string)($participante['apellido'] ?? '');
                                        $ciudadParticipante = (string)($participante['ciudad'] ?? '');
                                        $numeroParticipante = (int)($participante['numero_rifa'] ?? 0);
                                        $categoriaParticipante = (string)($participante['categoria'] ?? 'Sin categorÃ­a');
                                    ?>

                                    <tr>

                                        <td>#<?= $idParticipante ?></td>

                                        <td><?= $numeroParticipante ?></td>

                                        <td><?= escaparAdmin($categoriaParticipante) ?></td>

                                        <td>

                                            <form
                                                class="formulario-participante"
                                                data-formulario-participante
                                            >

                                                <input
                                                    type="hidden"
                                                    name="token_admin"
                                                    value="<?= escaparAdmin($tokenAdmin) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= $idParticipante ?>"
                                                >

                                                <input
                                                    type="text"
                                                    name="nombre"
                                                    value="<?= escaparAdmin($nombreParticipante) ?>"
                                                    maxlength="100"
                                                    aria-label="Nombre del participante <?= $idParticipante ?>"
                                                    placeholder="Nombre"
                                                    required
                                                >

                                                <input
                                                    type="text"
                                                    name="apellido"
                                                    value="<?= escaparAdmin($apellidoParticipante) ?>"
                                                    maxlength="100"
                                                    aria-label="Apellido del participante <?= $idParticipante ?>"
                                                    placeholder="Apellido"
                                                    required
                                                >

                                                <input
                                                    type="text"
                                                    name="ciudad"
                                                    value="<?= escaparAdmin($ciudadParticipante) ?>"
                                                    maxlength="100"
                                                    aria-label="Ciudad del participante <?= $idParticipante ?>"
                                                    placeholder="Ciudad"
                                                    required
                                                >

                                                <button type="submit" class="btn">
                                                    Guardar
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    <?php endif; ?>

                </div>

            </details>

        </section>

    <?php endif; ?>

</main>

<footer class="footer">
    <div class="contenedor">
        <p>La Rifa · Administración</p>
    </div>
</footer>

<script>
document.querySelectorAll('[data-formulario-participante]').forEach(function (formulario) {

    formulario.addEventListener('submit', async function (evento) {

        evento.preventDefault();

        const boton = formulario.querySelector('button[type="submit"]');
        const mensaje = document.getElementById('mensaje-participantes');
        const datos = new FormData(formulario);

        boton.disabled = true;
        boton.textContent = 'Guardando...';

        mensaje.textContent = '';
        mensaje.className = 'resultado-participante';

        try {

            const respuesta = await fetch('api/actualizar_participante.php', {
                method: 'POST',
                body: datos,
                credentials: 'same-origin'
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(
                    resultado.error || 'No se pudieron guardar los cambios.'
                );
            }

            mensaje.textContent = '✓ ' + (
                resultado.mensaje || 'Participante actualizado correctamente.'
            );

            mensaje.className = 'resultado-participante exito';

        } catch (error) {

            mensaje.textContent = 'Error: ' + error.message;
            mensaje.className = 'resultado-participante fallo';

        } finally {

            boton.disabled = false;
            boton.textContent = 'Guardar';

        }

    });

});
</script>

</body>
</html>
