<?php

session_start();
require_once __DIR__ . '/includes/conexion_datos.php';

if (($_SESSION['web_autenticado'] ?? false) !== true) {
    header('Location: index.php');
    exit;
}

$nombre = trim((string)($_GET['nombre'] ?? ''));
$apellido = trim((string)($_GET['apellido'] ?? ''));
$ciudad = trim((string)($_GET['ciudad'] ?? ''));
$categoria = trim((string)($_GET['categoria'] ?? ''));
$participantes = leerJSON('participantes.json');
$resultados = [];

$coincide = static function (string $busqueda, string $valor): bool {
    return $busqueda === ''
        || mb_stripos($valor, $busqueda, 0, 'UTF-8') !== false;
};

foreach ($participantes as $participante) {
    if (
        $coincide($nombre, (string)($participante['nombre'] ?? ''))
        && $coincide($apellido, (string)($participante['apellido'] ?? ''))
        && $coincide($ciudad, (string)($participante['ciudad'] ?? ''))
        && $coincide($categoria, (string)($participante['categoria'] ?? ''))
    ) {
        $resultados[] = $participante;
    }
}

function escaparBusqueda(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar participantes | La Rifa</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<header class="navbar">
    <div class="contenedor navbar-interior">
        <a href="panel.php" class="logo"><span class="logo-icono">R</span><span>La Rifa</span></a>
        <a href="salir.php" class="btn cerrar-sesion">Cerrar sesión</a>
    </div>
</header>

<main class="contenedor">
    <section class="panel-cabecera">
        <span class="etiqueta">Participantes</span>
        <h1>Buscar participantes</h1>
        <p class="texto-suave">Busca por nombre, apellido, ciudad y categoría.</p>
    </section>

    <form class="formulario tarjeta" method="GET" action="buscar.php">
        <div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" value="<?= escaparBusqueda($nombre) ?>"></div>
        <div class="campo"><label for="apellido">Apellido</label><input id="apellido" name="apellido" value="<?= escaparBusqueda($apellido) ?>"></div>
        <div class="campo"><label for="ciudad">Ciudad</label><input id="ciudad" name="ciudad" value="<?= escaparBusqueda($ciudad) ?>"></div>
        <div class="campo"><label for="categoria">Categoría</label><input id="categoria" name="categoria" value="<?= escaparBusqueda($categoria) ?>"></div>
        <button class="btn" type="submit">Buscar</button>
    </form>

    <?php if ($nombre !== '' || $apellido !== '' || $ciudad !== '' || $categoria !== ''): ?>
        <section class="tarjeta" style="margin-top:20px">
            <?php if ($resultados === []): ?>
                <p>Participante no encontrado</p>
            <?php else: ?>
                <h2>Participante encontrado</h2>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead><tr><th>Nombre</th><th>Apellido</th><th>Ciudad</th><th>Categoría</th><th>Número</th></tr></thead>
                        <tbody>
                        <?php foreach ($resultados as $participante): ?>
                            <tr>
                                <td><?= escaparBusqueda((string)($participante['nombre'] ?? '')) ?></td>
                                <td><?= escaparBusqueda((string)($participante['apellido'] ?? '')) ?></td>
                                <td><?= escaparBusqueda((string)($participante['ciudad'] ?? '')) ?></td>
                                <td><?= escaparBusqueda((string)($participante['categoria'] ?? 'Sin categoría')) ?></td>
                                <td><?= $participante['numero_rifa'] === null ? 'Pendiente' : (int)$participante['numero_rifa'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
