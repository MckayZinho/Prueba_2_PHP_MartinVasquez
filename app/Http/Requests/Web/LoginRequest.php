<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'usuario' => ['required', 'string'],
            'contrasena' => ['required', 'string'],
            'captcha' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'captcha.required' => 'Debes resolver la operación de seguridad.',
            'captcha.integer' => 'La respuesta de la operación debe ser un número.',
        ];
    }
}
