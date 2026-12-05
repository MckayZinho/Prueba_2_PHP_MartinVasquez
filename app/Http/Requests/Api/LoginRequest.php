<?php

namespace App\Http\Requests\Api;

class LoginRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'usuario' => ['required', 'string'],
            'contrasena' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        $mensaje = 'Debes enviar usuario y contraseña.';

        return [
            'usuario.required' => $mensaje,
            'usuario.string' => $mensaje,
            'contrasena.required' => $mensaje,
            'contrasena.string' => $mensaje,
        ];
    }
}
