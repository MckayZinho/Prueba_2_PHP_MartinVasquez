
<?php

session_start();

require_once __DIR__ . '/includes/conexion_datos.php';

$error = '';

if (($_SESSION['web_autenticado'] ?? false) === true) {
    if (($_SESSION['rol'] ?? '') === 'admin') {
        header('Location: admin.php');
    } else {
        header('Location: panel.php');
    }
    exit;
}

function generarCaptcha(): void
{
    $a = random_int(1, 9);
    $b = random_int(1, 9);

    $_SESSION['captcha_respuesta'] = $a + $b;
    $_SESSION['captcha_pregunta'] = "$a + $b";
}

if (!isset($_SESSION['captcha_respuesta'])) {
    generarCaptcha();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $captcha = filter_input(INPUT_POST, 'captcha', FILTER_VALIDATE_INT);

    $captchaCorrecto = (
        $captcha !== false
        && $captcha !== null
        && $captcha === $_SESSION['captcha_respuesta']
    );

    generarCaptcha();

    $autenticado = false;
    $rol = '';
    $usuarioAutenticado = '';

    if (!$captchaCorrecto) {
        $error = 'La respuesta de la operación es incorrecta.';

    } else {

        if (
            $usuario === 'admin'
            && $contrasena === '1234'
        ) {
            $autenticado = true;
            $rol = 'admin';
            $usuarioAutenticado = 'admin';

        } else {

            $usuarios = leerJSON('usuarios.json');

            foreach ($usuarios as $cuenta) {

                if (
                    isset($cuenta['usuario'], $cuenta['contrasena'])
                    && is_string($cuenta['usuario'])
                    && is_string($cuenta['contrasena'])
                    && strcasecmp($cuenta['usuario'], $usuario) === 0
                    && password_verify(
                        $contrasena,
                        $cuenta['contrasena']
                    )
                ) {
                    $autenticado = true;
                    $rol = $cuenta['rol'] ?? 'comprador';
                    $usuarioAutenticado = $cuenta['usuario'];
                    break;
                }
            }

            if ($autenticado && $rol !== 'comprador') {
                $autenticado = false;
            }
        }
    }

    if ($autenticado) {

        session_regenerate_id(true);

        $_SESSION['web_autenticado'] = true;
        $_SESSION['web_usuario'] = $usuarioAutenticado;
        $_SESSION['rol'] = $rol;

        unset(
            $_SESSION['captcha_respuesta'],
            $_SESSION['captcha_pregunta']
        );

        if ($rol === 'admin') {
            header('Location: admin.php');
        } else {
            header('Location: panel.php');
        }

        exit;

    } elseif ($error === '') {
        $error = 'El usuario o la contraseña son incorrectos.';
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | La Rifa</title>

    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<header class="navbar">
    <div class="contenedor">
        <a href="index.php" class="logo">
            <span class="logo-icono">R</span>
            <span>La Rifa</span>
        </a>
    </div>
</header>

<main class="contenedor">
    <section class="tarjeta" style="max-width:480px; margin:60px auto;">

        <span class="etiqueta">Bienvenido</span>

        <h1>Iniciar sesión</h1>

        <p class="texto-suave">
            Ingresa con tu cuenta para continuar.
        </p>

        <?php if ($error !== ''): ?>
            <div class="mensaje mensaje-error" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form class="formulario" method="POST" action="index.php">

            <div class="campo">
                <label for="usuario">Usuario</label>
                <input
                    type="text"
                    id="usuario"
                    name="usuario"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="campo">
                <label for="contrasena">Contraseña</label>
                <input
                    type="password"
                    id="contrasena"
                    name="contrasena"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="campo">
                <label for="captcha">
                    Resuelve esta operación:
                    <?= htmlspecialchars(
                        $_SESSION['captcha_pregunta'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </label>

                <input
                    type="number"
                    id="captcha"
                    name="captcha"
                    inputmode="numeric"
                    required
                >
            </div>

            <button type="submit" class="btn btn-ancho">
                Iniciar sesión
            </button>

        </form>

        <p style="text-align:center; margin-top:20px;">
            ¿No tienes cuenta?
            <a href="register.php">Regístrate aquí</a>
        </p>

    </section>
</main>

<footer class="footer">
    <div class="contenedor">
        <p>La Rifa · Sistema de rifas</p>
    </div>
</footer>

</body>
</html>
