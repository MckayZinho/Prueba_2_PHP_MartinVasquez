
<?php

session_start();

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../includes/seguridad.php';

verificarSesionAPI();

require_once __DIR__ . '/../includes/conexion_datos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'error' => 'Debes utilizar el método POST.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$datos = json_decode(file_get_contents('php://input'), true);

if (!is_array($datos)) {
    http_response_code(400);

    echo json_encode([
        'error' => 'Debes enviar un JSON válido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$nombre = is_string($datos['nombre'] ?? null) ? trim($datos['nombre']) : '';
$apellido = is_string($datos['apellido'] ?? null) ? trim($datos['apellido']) : '';
$ciudad = is_string($datos['ciudad'] ?? null) ? trim($datos['ciudad']) : '';
$numeroRifa = $datos['numero_rifa'] ?? null;

if (
    $nombre === '' ||
    $apellido === '' ||
    $ciudad === '' ||
    mb_strlen($nombre) > 100 ||
    mb_strlen($apellido) > 100 ||
    mb_strlen($ciudad) > 100 ||
    preg_match('/[\x00-\x1F\x7F]/u', $nombre) ||
    preg_match('/[\x00-\x1F\x7F]/u', $apellido) ||
    preg_match('/[\x00-\x1F\x7F]/u', $ciudad) ||
    !(is_int($numeroRifa) || (is_string($numeroRifa) && ctype_digit($numeroRifa))) ||
    (int)$numeroRifa < 1 ||
    (int)$numeroRifa > 100
) {
    http_response_code(400);

    echo json_encode([
        'error' => 'Debes enviar nombre, apellido, ciudad y un número de rifa positivo.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$participantes = leerJSON('participantes.json');

$maxId = 0;

foreach ($participantes as $participante) {
    if ((int)($participante['numero_rifa'] ?? 0) === (int)$numeroRifa) {
        http_response_code(409);

        echo json_encode([
            'error' => 'Ese número de rifa ya está asignado.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $idActual = (int)($participante['id'] ?? 0);

    if ($idActual > $maxId) {
        $maxId = $idActual;
    }
}

$nuevoParticipante = [
    'id' => $maxId + 1,
    'nombre' => $nombre,
    'apellido' => $apellido,
    'ciudad' => $ciudad,
    'numero_rifa' => (int)$numeroRifa,
    'categoria' => 'comprador'
];

$participantes[] = $nuevoParticipante;

if (!guardarJSON('participantes.json', $participantes)) {
    http_response_code(500);

    echo json_encode([
        'error' => 'No se pudo guardar el participante.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

http_response_code(201);

echo json_encode([
    'mensaje' => 'Participante registrado correctamente.',
    'participante' => $nuevoParticipante
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

?>
