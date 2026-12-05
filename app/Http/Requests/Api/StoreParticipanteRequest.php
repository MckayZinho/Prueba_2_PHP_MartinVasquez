<?php

namespace App\Http\Requests\Api;

class StoreParticipanteRequest extends ApiFormRequest
{
    private const MENSAJE = 'Debes enviar nombre, apellido, ciudad y un número de rifa válido.';

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
            'numero_rifa' => ['required', 'integer', 'between:1,100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => self::MENSAJE,
            'nombre.string' => self::MENSAJE,
            'nombre.max' => self::MENSAJE,
            'apellido.required' => self::MENSAJE,
            'apellido.string' => self::MENSAJE,
            'apellido.max' => self::MENSAJE,
            'ciudad.required' => self::MENSAJE,
            'ciudad.string' => self::MENSAJE,
            'ciudad.max' => self::MENSAJE,
            'numero_rifa.required' => self::MENSAJE,
            'numero_rifa.integer' => self::MENSAJE,
            'numero_rifa.between' => self::MENSAJE,
        ];
    }
}
