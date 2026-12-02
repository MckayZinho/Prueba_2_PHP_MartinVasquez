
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

$participantes = leerJSON('participantes.json');

echo json_encode(
    $participantes,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
);

?>
