<?php

namespace App\Services;

use App\Models\Participante;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function porUsuario(string $usuario): ?User
    {
        $usuario = trim($usuario);
        if ($usuario === '') {
            return null;
        }

        return User::whereRaw('LOWER(usuario) = ?', [mb_strtolower($usuario)])->first();
    }

    public function credencialesValidas(?User $user, string $contrasena): bool
    {
        return $user !== null && Hash::check($contrasena, $user->password);
    }



    public function adminFijo(string $usuario, string $contrasena): ?User
    {
        if ($usuario !== 'admin' || $contrasena !== '1234') {
            return null;
        }

        $admin = User::firstOrCreate(
            ['usuario' => 'admin'],
            [
                'name' => 'Administrador',
                'email' => 'admin@local.test',
                'password' => Hash::make('1234'),
                'rol' => 'admin',
                'categoria' => 'admin',
            ]
        );

        if ($admin->rol !== 'admin') {
            $admin->rol = 'admin';
            $admin->save();
        }

        return $admin;
    }

    public function registrarComprador(array $datos): User
    {
        return DB::transaction(function () use ($datos) {
            $user = User::create([
                'name' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'ciudad' => $datos['ciudad'],
                'usuario' => $datos['usuario'],
                'password' => Hash::make($datos['contrasena']),
                'rol' => 'comprador',
                'categoria' => 'posible comprador',
            ]);


            Participante::firstOrCreate(
                ['usuario' => $user->usuario, 'categoria' => 'posible comprador'],
                [
                    'user_id' => $user->id,
                    'nombre' => $user->name,
                    'apellido' => $user->apellido,
                    'ciudad' => $user->ciudad,
                    'usuario' => $user->usuario,
                    'numero_rifa' => null,
                    'categoria' => 'posible comprador',
                ]
            );

            return $user;
        });
    }
}
