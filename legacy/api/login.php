
<?php

session_start();

header('Content-Type: application/json; charset=UTF-8');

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

$usuarioCorrecto = 'admin';
$contrasenaCorrecta = '1234';

$usuario = $datos['usuario'] ?? '';
$contrasena = $datos['contrasena'] ?? '';

if (
    !is_string($usuario) ||
    !is_string($contrasena) ||
    $usuario !== $usuarioCorrecto ||
    $contrasena !== $contrasenaCorrecta
) {
    http_response_code(401);

    echo json_encode([
        'error' => 'Usuario o contraseña incorrectos.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

session_regenerate_id(true);

$_SESSION['api_autenticado'] = true;
$_SESSION['api_usuario'] = $usuario;

echo json_encode([
    'mensaje' => 'Inicio de sesión exitoso.',
    'usuario' => $usuario
], JSON_UNESCAPED_UNICODE);

?>
