
<?php

function decodificarJSON(string $contenido)
{
    // Algunos editores guardan UTF-8 con BOM; json_decode no lo acepta.
    $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);

    return json_decode($contenido, true);
}

function leerJSON(string $archivo): array
{
    $ruta = __DIR__ . '/../datos/' . $archivo;

    if (!file_exists($ruta)) {
        return [];
    }

    $contenido = file_get_contents($ruta);
    $datos = decodificarJSON($contenido);

    return is_array($datos) ? $datos : [];
}

function guardarJSON(string $archivo, array $datos): bool
{
    $ruta = __DIR__ . '/../datos/' . $archivo;

    $contenido = json_encode(
        $datos,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    if ($contenido === false) {
        return false;
    }

    return file_put_contents($ruta, $contenido, LOCK_EX) !== false;
}

?>
