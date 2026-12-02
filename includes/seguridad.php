
<?php

function verificarSesionAPI(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (($_SESSION['api_autenticado'] ?? false) !== true) {
        http_response_code(401);

        header('Content-Type: application/json; charset=UTF-8');

        echo json_encode([
            'error' => 'Debes iniciar sesión para acceder a este servicio.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }
}

?>
