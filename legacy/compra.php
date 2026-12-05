
<?php

session_start();

require_once __DIR__ . '/includes/conexion_datos.php';

if (($_SESSION['web_autenticado'] ?? false) !== true
    || ($_SESSION['rol'] ?? '') !== 'comprador') {
    header('Location: index.php');
    exit;
}

$usuarioSesion = (string) ($_SESSION['web_usuario'] ?? '');

if ($usuarioSesion === '') {
    header('Location: salir.php');
    exit;
}

$precioUnitario = 2000;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);

    if ($cantidad === false || $cantidad === null
        || $cantidad < 1 || $cantidad > 100) {

        $error = 'Elige una cantidad entre 1 y 100 números.';

    } elseif (
        !isset($_FILES['comprobante'])
        || $_FILES['comprobante']['error'] !== UPLOAD_ERR_OK
    ) {

        $error = 'Debes adjuntar una imagen como comprobante.';

    } elseif ($_FILES['comprobante']['size'] > 5 * 1024 * 1024) {

        $error = 'La imagen no puede superar los 5 MB.';

    } else {

        $archivoTemporal = $_FILES['comprobante']['tmp_name'];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $tipo = $finfo->file($archivoTemporal);

        $tiposPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif'
        ];

        if (!isset($tiposPermitidos[$tipo])) {

            $error = 'El archivo debe ser una imagen JPG, PNG, WEBP o GIF.';

        } else {

$usuarios = leerJSON('usuarios.json');
            $cuentaComprador = null;

            foreach ($usuarios as $cuenta) {
                if (
                    isset($cuenta['usuario'])
                    && strcasecmp(
                        (string) $cuenta['usuario'],
                        $usuarioSesion
                    ) === 0
                ) {
                    $cuentaComprador = $cuenta;
                    break;
                }
            }

            if ($cuentaComprador === null) {

                $error = 'No se encontraron los datos de tu cuenta.';

            } else {

$solicitudes = leerJSON('solicitudes.json');
                $tienePendiente = false;

                foreach ($solicitudes as $solicitud) {
                    if (
                        strcasecmp(
                            (string) ($solicitud['usuario'] ?? ''),
                            $usuarioSesion
                        ) === 0
                        && ($solicitud['estado'] ?? '') === 'pendiente'
                    ) {
                        $tienePendiente = true;
                        break;
                    }
                }

                if ($tienePendiente) {

                    $error = 'Ya tienes una solicitud pendiente de revisión. Espera a que el administrador la revise.';

                } else {

$carpeta = __DIR__ . '/comprobantes/';

                    if (!is_dir($carpeta)
                        && !mkdir($carpeta, 0755, true)
                        && !is_dir($carpeta)) {

                        $error = 'No se pudo preparar la carpeta de comprobantes.';

                    } else {

                        $nombreArchivo = bin2hex(random_bytes(16))
                            . '.' . $tiposPermitidos[$tipo];

                        $destino = $carpeta . $nombreArchivo;

                        if (!move_uploaded_file($archivoTemporal, $destino)) {

                            $error = 'No se pudo guardar la imagen. Inténtalo nuevamente.';

                        } else {

$nuevoId = 1;

                            foreach ($solicitudes as $solicitud) {
                                $nuevoId = max(
                                    $nuevoId,
                                    (int) ($solicitud['id'] ?? 0) + 1
                                );
                            }

                            $nuevaSolicitud = [
                                'id' => $nuevoId,
                                'usuario_id' => (int) ($cuentaComprador['id'] ?? 0),
                                'nombre' => (string) ($cuentaComprador['nombre'] ?? ''),
                                'apellido' => (string) ($cuentaComprador['apellido'] ?? ''),
                                'ciudad' => (string) ($cuentaComprador['ciudad'] ?? ''),
                                'usuario' => (string) $cuentaComprador['usuario'],
                                'cantidad' => $cantidad,
                                'precio_unitario' => $precioUnitario,
                                'total' => $cantidad * $precioUnitario,
                                'comprobante' => $nombreArchivo,
                                'numeros' => [],
                                'estado' => 'pendiente',
                                'fecha' => date('Y-m-d H:i:s')
                            ];

                            $solicitudes[] = $nuevaSolicitud;

                            if (guardarJSON('solicitudes.json', $solicitudes)) {

                                $_SESSION['solicitud_id'] = $nuevoId;
                                $_SESSION['cantidad_comprada'] = $cantidad;
                                $_SESSION['compra_activa'] = true;
                                $_SESSION['estado_pago'] = 'pendiente';
                                $_SESSION['comprobante_nombre'] = $nombreArchivo;
                                $_SESSION['numeros_seleccionados'] = [];

                                $_SESSION['token_rifa'] = bin2hex(random_bytes(16));

                                header('Location: rifa.php');
                                exit;

                            } else {

                                if (is_file($destino)) {
                                    unlink($destino);
                                }

                                $error = 'No se pudo registrar la solicitud. Inténtalo nuevamente.';
                            }
                        }
                    }
                }
            }
        }
    }
}

function escaparCompra(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compra de números | La Rifa</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<header class="navbar">
    <div class="contenedor">
        <a href="panel.php" class="logo">
            <span class="logo-icono">R</span>
            <span>La Rifa</span>
        </a>
    </div>
</header>

<main class="contenedor">

    <section class="panel-cabecera">
        <span class="etiqueta">🎟️ Primer paso</span>
        <h1>Compra tus números</h1>
        <p class="texto-suave">
            Elige cuántos números quieres y adjunta tu comprobante
            para continuar a la selección.
        </p>
    </section>

    <section class="tarjeta">
        <h2>1. ¿Cuántos números quieres?</h2>

        <form class="formulario" method="POST"
              action="compra.php" enctype="multipart/form-data">

            <div class="campo">
                <label for="cantidad">Cantidad de números (1 a 100)</label>
                <input
                    type="number"
                    id="cantidad"
                    name="cantidad"
                    min="1"
                    max="100"
                    value="<?= escaparCompra(
                        (string) ($_POST['cantidad'] ?? '1')
                    ) ?>"
                    required
                >
                <span class="ayuda-campo">
                    Cada número cuesta $2.000.
                </span>
            </div>

            <div class="campo">
                <label for="comprobante">2. Adjunta tu comprobante</label>
                <input
                    type="file"
                    id="comprobante"
                    name="comprobante"
                    accept=".jpg,.jpeg,.png,.webp,.gif,image/*"
                    required
                >
                <span class="ayuda-campo">
                    JPG, PNG, WEBP o GIF. Máximo 5 MB.
                </span>
            </div>

            <?php if ($error !== ''): ?>
                <div class="mensaje mensaje-error" role="alert">
                    <?= escaparCompra($error) ?>
                </div>
            <?php endif; ?>

            <div class="tarjeta" style="background:#fffaf3;">
                <p class="texto-suave">Precio por número</p>
                <h3>$2.000</h3>
                <p class="texto-suave">
                    Ejemplo: 3 números = $6.000.
                </p>
                <p class="texto-suave">
                    Tu comprobante quedará pendiente de revisión.
                </p>
            </div>

            <button type="submit" class="btn btn-ancho">
                Enviar comprobante y elegir números →
            </button>

        </form>

        <p class="texto-suave" style="margin-top:18px;">
            El envío del comprobante no confirma por sí solo el pago.
            El administrador deberá revisarlo.
        </p>
    </section>

    <p style="margin:25px 0;">
        <a href="panel.php">← Volver al panel</a>
    </p>

</main>

<footer class="footer">
    <div class="contenedor">
        <p>La Rifa · Sistema de administración</p>
    </div>
</footer>

</body>
</html>
