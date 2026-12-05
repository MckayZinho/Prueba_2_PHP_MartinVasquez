<?php

namespace App\Services;

/**
 * Gestiona el captcha aritmético de la pantalla de login usando la sesión
 * de Laravel (nunca la sesión nativa de PHP).
 */
class CaptchaService
{
    public function asegurar(): void
    {
        if (!session()->has('captcha_respuesta')) {
            $this->refrescar();
        }
    }

    public function refrescar(): void
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);

        session([
            'captcha_respuesta' => $a + $b,
            'captcha_pregunta' => "$a + $b",
        ]);
    }

    public function verificar(int $respuesta): bool
    {
        $esperada = session('captcha_respuesta');

        return $esperada !== null && $respuesta === (int) $esperada;
    }
}
