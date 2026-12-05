<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class CompraRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cantidad' => ['required', 'integer', 'min:1', 'max:100'],
            'comprobante' => ['required', 'file', 'image', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif'],
        ];
    }

    public function messages(): array
    {
        return [
            'cantidad.required' => 'Debes indicar cuántos números quieres comprar.',
            'cantidad.integer' => 'La cantidad de números debe ser un número entero.',
            'cantidad.min' => 'Debes comprar al menos un número.',
            'cantidad.max' => 'Puedes comprar como máximo 100 números.',
            'comprobante.required' => 'Debes adjuntar tu comprobante de pago.',
            'comprobante.image' => 'El comprobante debe ser una imagen válida.',
            'comprobante.mimes' => 'El comprobante debe ser JPG, JPEG, PNG, WEBP o GIF.',
            'comprobante.max' => 'El comprobante no puede superar los 5 MB.',
        ];
    }
}
