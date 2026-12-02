<?php

session_start();
require_once __DIR__ . '/includes/conexion_datos.php';

if (($_SESSION['web_autenticado'] ?? false) !== true) {
    header('Location: index.php');
    exit;
}

$usuarioActual = (string)($_SESSION['web_usuario'] ?? '');
$solicitudes = leerJSON('solicitudes.json');
$misSolicitudes = [];

foreach ($solicitudes as $solicitud) {
    if (strcasecmp((string)($solicitud['usuario'] ?? ''), $usuarioActual) === 0) {
        $misSolicitudes[] = $solicitud;
    }
}

function escaparSolicitud($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function claseEstadoSolicitud(string $estado): string
{
    return match (strtolower($estado)) {
        'aprobada' => 'estado-aprobada',
        'rechazada' => 'estado-rechazada',
        default => 'estado-pendiente',
    };
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis solicitudes | La Rifa</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        .solicitudes-cabecera { padding: 38px 0 24px; }
        .solicitud-lista { display: grid; gap: 20px; }
        .solicitud-detalle { display: grid; gap: 10px; }
        .solicitud-detalle p { margin: 0; }
        .estado-solicitud { display: inline-block; width: fit-content; padding: 6px 12px; border-radius: 999px; font-weight: 750; }
        .estado-aprobada { background: #edfff6; color: #16865b; }
        .estado-rechazada { background: #fff1f2; color: #c03948; }
        .estado-pendiente { background: #fff0e9; color: #b84e31; }
        .numeros-solicitud { display: flex; flex-wrap: wrap; gap: 8px; }
        .numero-solicitud { padding: 5px 10px; border-radius: 8px; background: #f1efff; color: var(--primario); font-weight: 750; }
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
    <section class="solicitudes-cabecera">
        <span class="etiqueta">Área de participante</span>
        <h1>Mis solicitudes</h1>
        <p class="texto-suave">Consulta el estado de tus solicitudes de participación.</p>
    </section>

    <?php if ($misSolicitudes === []): ?>
        <section class="tarjeta">
            <h2>Aún no tienes solicitudes</h2>
            <p class="texto-suave">Cuando realices una compra, aparecerá aquí.</p>
            <a class="btn" href="compra.php">Comprar números</a>
        </section>
    <?php else: ?>
        <section class="solicitud-lista">
            <?php foreach (array_reverse($misSolicitudes) as $solicitud): ?>
                <?php
                $estado = (string)($solicitud['estado'] ?? 'pendiente');
                $numeros = is_array($solicitud['numeros'] ?? null) ? $solicitud['numeros'] : [];
                $comprobante = basename((string)($solicitud['comprobante'] ?? ''));
                $rutaComprobante = __DIR__ . '/comprobantes/' . $comprobante;
                ?>
                <article class="tarjeta solicitud-detalle">
                    <h2>Solicitud #<?= (int)($solicitud['id'] ?? 0) ?></h2>
                    <span class="estado-solicitud <?= claseEstadoSolicitud($estado) ?>">
                        <?= escaparSolicitud(ucfirst($estado)) ?>
                    </span>
                    <p><strong>Fecha:</strong> <?= escaparSolicitud($solicitud['fecha'] ?? '') ?></p>
                    <p><strong>Cantidad:</strong> <?= (int)($solicitud['cantidad'] ?? 0) ?></p>
                    <p><strong>Total:</strong> $<?= number_format((int)($solicitud['total'] ?? 0), 0, ',', '.') ?></p>

                    <div>
                        <strong>Números seleccionados:</strong>
                        <?php if ($numeros === []): ?>
                            <span class="texto-suave">Pendientes de selección.</span>
                        <?php else: ?>
                            <div class="numeros-solicitud">
                                <?php foreach ($numeros as $numero): ?>
                                    <span class="numero-solicitud"><?= (int)$numero ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($comprobante !== '' && is_file($rutaComprobante)): ?>
                        <p><a href="comprobantes/<?= rawurlencode($comprobante) ?>" target="_blank" rel="noopener">Ver comprobante</a></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
