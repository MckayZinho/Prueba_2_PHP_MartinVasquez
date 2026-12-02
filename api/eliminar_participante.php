
<?php

session_start();

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../includes/seguridad.php';

verificarSesionAPI();

require_once __DIR__ . '/../includes/conexion_datos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'error' => 'Este servicio requiere el método GET.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$id = $_GET['id'] ?? null;

if (!is_numeric($id) || (int)$id <= 0) {
    http_response_code(400);

    echo json_encode([
        'error' => 'Debes indicar un ID válido en la URL.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$participantes = leerJSON('participantes.json');

$encontrado = false;
$participantesActualizados = [];

foreach ($participantes as $participante) {
    if ((int)($participante['id'] ?? 0) === (int)$id) {
        $encontrado = true;
    } else {
        $participantesActualizados[] = $participante;
    }
}

if (!$encontrado) {
    http_response_code(404);

    echo json_encode([
        'error' => 'No se encontró un participante con ese ID.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (!guardarJSON('participantes.json', $participantesActualizados)) {
    http_response_code(500);

    echo json_encode([
        'error' => 'No se pudo eliminar el participante.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

echo json_encode([
    'mensaje' => 'Participante eliminado correctamente.',
    'id_eliminado' => (int)$id
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

?>
