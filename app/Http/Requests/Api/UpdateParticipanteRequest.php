<?php

namespace App\Http\Requests\Api;

class UpdateParticipanteRequest extends ApiFormRequest
{
    private const MENSAJE_DATOS = 'Nombre, apellido y ciudad son obligatorios y no pueden superar los 100 caracteres.';

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'Debes indicar un ID de participante válido.',
            'id.integer' => 'Debes indicar un ID de participante válido.',
            'id.min' => 'Debes indicar un ID de participante válido.',
            'nombre.required' => self::MENSAJE_DATOS,
            'nombre.string' => self::MENSAJE_DATOS,
            'nombre.max' => self::MENSAJE_DATOS,
            'apellido.required' => self::MENSAJE_DATOS,
            'apellido.string' => self::MENSAJE_DATOS,
            'apellido.max' => self::MENSAJE_DATOS,
            'ciudad.required' => self::MENSAJE_DATOS,
            'ciudad.string' => self::MENSAJE_DATOS,
            'ciudad.max' => self::MENSAJE_DATOS,
        ];
    }
}
