<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Almacenamiento privado de comprobantes de pago.
 *
 * Los archivos no se exponen públicamente: se sirven mediante el
 * ComprobanteController, que valida permisos.
 */
class ComprobanteService
{
    public const DISK = 'comprobantes';

    public function guardar(UploadedFile $archivo): string
    {
        $extension = strtolower((string) ($archivo->extension() ?: $archivo->getClientOriginalExtension()));
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';
        $nombre = Str::random(40) . '.' . $extension;

        $guardado = Storage::disk(self::DISK)->putFileAs('', $archivo, $nombre);
        if ($guardado === false) {
            throw new RuntimeException('No se pudo guardar el comprobante de pago.');
        }

        return $nombre;
    }

    public function ruta(string $archivo): ?string
    {
        $archivo = $this->nombreSeguro($archivo);
        if ($archivo === '' || !Storage::disk(self::DISK)->exists($archivo)) {
            return null;
        }

        return Storage::disk(self::DISK)->path($archivo);
    }

    public function eliminar(string $archivo): void
    {
        $archivo = $this->nombreSeguro($archivo);
        if ($archivo !== '') {
            Storage::disk(self::DISK)->delete($archivo);
        }
    }

    public function nombreSeguro(string $archivo): string
    {
        return basename(str_replace('\\', '/', $archivo));
    }
}
