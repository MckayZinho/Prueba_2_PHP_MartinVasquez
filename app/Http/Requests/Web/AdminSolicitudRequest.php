<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class AdminSolicitudRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'accion' => ['required', 'in:aprobar,rechazar'],
            'solicitud_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
