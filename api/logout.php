
<?php

session_start();

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    echo json_encode([
        'error' => 'Este servicio requiere el método GET.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (($_SESSION['api_autenticado'] ?? false) !== true) {
    http_response_code(401);

    echo json_encode([
        'error' => 'No hay una sesión iniciada.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

unset($_SESSION['api_autenticado']);
unset($_SESSION['api_usuario']);

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $parametros['path'],
        $parametros['domain'],
        $parametros['secure'],
        $parametros['httponly']
    );
}

session_destroy();

echo json_encode([
    'mensaje' => 'Sesión cerrada correctamente.'
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

?>
