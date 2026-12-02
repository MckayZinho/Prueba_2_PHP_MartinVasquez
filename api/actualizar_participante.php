<?php

session_start();

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../includes/conexion_datos.php';

$sesionAPI = ($_SESSION['api_autenticado'] ?? false) === true;
$sesionAdminWeb = (
    ($_SESSION['web_autenticado'] ?? false) === true
    && ($_SESSION['rol'] ?? '') === 'admin'
);

if (!$sesionAPI && !$sesionAdminWeb) {
    http_response_code(403);

    echo json_encode([
        'error' => 'No tienes autorización para actualizar participantes.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);

    echo json_encode([
        'error' => 'Este servicio requiere el método POST.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$tokenRecibido = $_POST['token_admin'] ?? '';
$tokenSesion = $_SESSION['token_admin'] ?? '';

if (
    !$sesionAPI
    && (
        !is_string($tokenRecibido)
        || !is_string($tokenSesion)
        || $tokenSesion === ''
        || !hash_equals($tokenSesion, $tokenRecibido)
    )
) {
    http_response_code(403);

    echo json_encode([
        'error' => 'El token de seguridad no es válido. Recarga el panel.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

$nombre = trim((string)($_POST['nombre'] ?? ''));
$apellido = trim((string)($_POST['apellido'] ?? ''));
$ciudad = trim((string)($_POST['ciudad'] ?? ''));

if ($id === false || $id === null || $id < 1) {
    http_response_code(400);

    echo json_encode([
        'error' => 'Debes indicar un ID de participante válido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (
    $nombre === ''
    || $apellido === ''
    || $ciudad === ''
    || mb_strlen($nombre) > 100
    || mb_strlen($apellido) > 100
    || mb_strlen($ciudad) > 100
    || preg_match('/[\x00-\x1F\x7F]/u', $nombre)
    || preg_match('/[\x00-\x1F\x7F]/u', $apellido)
    || preg_match('/[\x00-\x1F\x7F]/u', $ciudad)
) {
    http_response_code(400);

    echo json_encode([
        'error' => 'Nombre, apellido y ciudad son obligatorios y no pueden superar los 100 caracteres.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$ruta = __DIR__ . '/../datos/participantes.json';

if (!is_file($ruta) || !is_readable($ruta)) {
    http_response_code(500);

    echo json_encode([
        'error' => 'No se encuentra participantes.json o no se puede leer.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$bloqueo = fopen($ruta . '.lock', 'c');

if ($bloqueo === false || !flock($bloqueo, LOCK_EX)) {
    if (is_resource($bloqueo)) {
        fclose($bloqueo);
    }

    http_response_code(500);

    echo json_encode([
        'error' => 'No se pudo bloquear el archivo de participantes.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$contenido = file_get_contents($ruta);
$participantes = decodificarJSON((string)$contenido);

if (!is_array($participantes)) {
    flock($bloqueo, LOCK_UN);
    fclose($bloqueo);

    http_response_code(500);

    echo json_encode([
        'error' => 'El archivo de participantes no contiene JSON válido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$indice = null;

foreach ($participantes as $i => $participante) {
    if ((int)($participante['id'] ?? 0) === $id) {
        $indice = $i;
        break;
    }
}

if ($indice === null) {
    flock($bloqueo, LOCK_UN);
    fclose($bloqueo);

    http_response_code(404);

    echo json_encode([
        'error' => 'No se encontró un participante con el ID indicado.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$participantes[$indice]['nombre'] = $nombre;
$participantes[$indice]['apellido'] = $apellido;
$participantes[$indice]['ciudad'] = $ciudad;

$json = json_encode(
    $participantes,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
);

if ($json === false) {
    flock($bloqueo, LOCK_UN);
    fclose($bloqueo);

    http_response_code(500);

    echo json_encode([
        'error' => 'No se pudieron preparar los datos para guardar.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$guardado = file_put_contents(
    $ruta,
    $json . PHP_EOL,
    LOCK_EX
);

flock($bloqueo, LOCK_UN);
fclose($bloqueo);

if ($guardado === false) {
    http_response_code(500);

    echo json_encode([
        'error' => 'No se pudieron guardar los cambios.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

echo json_encode([
    'mensaje' => 'Participante actualizado correctamente.',
    'participante' => [
        'id' => $id,
        'nombre' => $nombre,
        'apellido' => $apellido,
        'ciudad' => $ciudad
    ]
], JSON_UNESCAPED_UNICODE);
