<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
            'usuario' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[a-zA-Z0-9_]+$/', 'unique:users,usuario'],
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'usuario.regex' => 'El usuario debe tener entre 3 y 20 caracteres, usando letras, números o guion bajo.',
            'usuario.unique' => 'Ese nombre de usuario ya está en uso.',
            'contrasena.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }
}
