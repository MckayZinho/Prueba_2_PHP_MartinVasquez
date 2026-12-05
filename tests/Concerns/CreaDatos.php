<?php

namespace Tests\Concerns;

use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

trait CreaDatos
{
    protected function crearUsuario(array $atributos = []): User
    {
        $usuario = $atributos['usuario'] ?? 'usuario' . random_int(1000, 9999);

        return User::create(array_merge([
            'name' => 'Ana',
            'apellido' => 'Pérez',
            'ciudad' => 'Santiago',
            'usuario' => $usuario,
            'email' => $usuario . '@example.test',
            'password' => Hash::make('secreto123'),
            'rol' => 'comprador',
            'categoria' => 'posible comprador',
        ], $atributos));
    }

    protected function crearAdmin(array $atributos = []): User
    {
        return $this->crearUsuario(array_merge([
            'usuario' => 'admin' . random_int(1000, 9999),
            'rol' => 'admin',
            'categoria' => 'admin',
        ], $atributos));
    }

    protected function crearSolicitud(User $user, array $atributos = []): Solicitud
    {
        return Solicitud::create(array_merge([
            'user_id' => $user->id,
            'nombre' => $user->name,
            'apellido' => $user->apellido,
            'ciudad' => $user->ciudad,
            'usuario' => $user->usuario,
            'cantidad' => 2,
            'precio_unitario' => 2000,
            'total' => 4000,
            'comprobante' => 'recibo.png',
            'numeros' => [],
            'estado' => 'pendiente',
        ], $atributos));
    }

    protected function comprobantePng(string $nombre = 'comprobante.png'): UploadedFile
    {
        $contenido = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC'
        );

        $ruta = tempnam(sys_get_temp_dir(), 'comprobante_');
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, $nombre, 'image/png', null, true);
    }
}
