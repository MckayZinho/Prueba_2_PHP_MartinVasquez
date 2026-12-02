
<?php

session_start();

require_once __DIR__ . '/includes/conexion_datos.php';

$error = '';
$exito = '';

$nombre = '';
$apellido = '';
$ciudad = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $confirmacion = $_POST['confirmacion'] ?? '';

    if ($nombre === '' || $apellido === '' || $ciudad === '') {
        $error = 'Debes ingresar nombre, apellido y ciudad.';
    } elseif (mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100 || mb_strlen($ciudad) > 100) {
        $error = 'Nombre, apellido y ciudad no pueden superar los 100 caracteres.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $usuario)) {
        $error = 'El usuario debe tener entre 3 y 20 caracteres, usando letras, números o guion bajo.';
    } elseif (strlen($contrasena) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($contrasena !== $confirmacion) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $usuarios = leerJSON('usuarios.json');

        foreach ($usuarios as $cuenta) {
            if (
                isset($cuenta['usuario']) &&
                strcasecmp((string) $cuenta['usuario'], $usuario) === 0
            ) {
                $error = 'Ese nombre de usuario ya está registrado.';
                break;
            }
        }

        if ($error === '') {
            $nuevoId = 1;

            foreach ($usuarios as $cuenta) {
                $nuevoId = max(
                    $nuevoId,
                    (int) ($cuenta['id'] ?? 0) + 1
                );
            }

            $usuarios[] = [
                'id' => $nuevoId,
                'nombre' => $nombre,
                'apellido' => $apellido,
                'ciudad' => $ciudad,
                'usuario' => $usuario,
                'contrasena' => password_hash(
                    $contrasena,
                    PASSWORD_DEFAULT
                ),
                'categoria' => 'posible comprador'
            ];

            if (guardarJSON('usuarios.json', $usuarios)) {
                $exito = '¡Tu cuenta se creó correctamente! Ya puedes iniciar sesión.';
                $nombre = '';
                $apellido = '';
                $ciudad = '';
                $usuario = '';
            } else {
                $error = 'No se pudo guardar la cuenta. Revisa los permisos de la carpeta datos.';
            }
        }
    }
}

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta | La Rifa</title>
    <link rel="stylesheet" href="css/estilos.css">

    <style>
        .registro-contenedor {
            width: 100%;
            max-width: 480px;
            margin: 40px auto;
            padding: 24px;
        }

        .registro-formulario {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-top: 24px;
        }

        .registro-formulario label {
            display: block;
            margin-bottom: 6px;
        }

        .registro-formulario input {
            box-sizing: border-box;
            width: 100%;
            padding: 12px;
            border: 1px solid #bbb;
            border-radius: 8px;
            font: inherit;
        }

        .registro-formulario button {
            width: 100%;
            padding: 13px;
            cursor: pointer;
            font: inherit;
        }

        .registro-mensaje {
            padding: 12px;
            margin-top: 16px;
            border-radius: 8px;
            overflow-wrap: anywhere;
        }

        .registro-error {
            background: #ffe7e7;
            color: #8b1717;
        }

        .registro-exito {
            background: #e4f8e9;
            color: #155724;
        }

        .registro-enlace {
            margin-top: 20px;
            text-align: center;
        }
    </style>
</head>
<body>

    <main class="contenedor">
        <section class="registro-contenedor">

            <header style="text-align:center; margin-bottom:24px;">
                <a href="index.php" class="logo"
                   style="justify-content:center; text-decoration:none;">
                    <span class="logo-icono">R</span>
                    <span>La Rifa</span>
                </a>

                <p>Crea tu cuenta y prepárate para participar.</p>
            </header>

            <div class="tarjeta">
                <h1>Crear una cuenta</h1>
                <p>Ingresa tus datos para registrarte.</p>

                <?php if ($error !== ''): ?>
                    <div class="registro-mensaje registro-error" role="alert">
                        <?= escapar($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($exito !== ''): ?>
                    <div class="registro-mensaje registro-exito" role="status">
                        <?= escapar($exito) ?>
                        <p><a href="index.php">Iniciar sesión</a></p>
                    </div>
                <?php endif; ?>

                <form class="registro-formulario" method="POST"
                      action="register.php">

                    <div>
                        <label for="nombre">Nombre</label>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            maxlength="100"
                            autocomplete="given-name"
                            value="<?= escapar($nombre) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="apellido">Apellido</label>
                        <input
                            type="text"
                            id="apellido"
                            name="apellido"
                            maxlength="100"
                            autocomplete="family-name"
                            value="<?= escapar($apellido) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="ciudad">Ciudad</label>
                        <input
                            type="text"
                            id="ciudad"
                            name="ciudad"
                            maxlength="100"
                            autocomplete="address-level2"
                            value="<?= escapar($ciudad) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="usuario">Nombre de usuario</label>
                        <input
                            type="text"
                            id="usuario"
                            name="usuario"
                            minlength="3"
                            maxlength="20"
                            pattern="[a-zA-Z0-9_]+"
                            autocomplete="username"
                            value="<?= escapar($usuario) ?>"
                            placeholder="Ejemplo: jugador123"
                            required
                        >
                        <small>Entre 3 y 20 caracteres: letras, números o guion bajo.</small>
                    </div>

                    <div>
                        <label for="contrasena">Contraseña</label>
                        <input
                            type="password"
                            id="contrasena"
                            name="contrasena"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                        <small>Mínimo 8 caracteres.</small>
                    </div>

                    <div>
                        <label for="confirmacion">Confirmar contraseña</label>
                        <input
                            type="password"
                            id="confirmacion"
                            name="confirmacion"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-ancho">
                        Crear mi cuenta
                    </button>
                </form>

                <p class="registro-enlace">
                    ¿Ya tienes cuenta?
                    <a href="index.php">Inicia sesión</a>
                </p>
            </div>

        </section>
    </main>

</body>
</html>
