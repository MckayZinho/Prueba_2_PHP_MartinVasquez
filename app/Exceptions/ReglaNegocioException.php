<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Excepción para reglas de negocio que deben mostrarse al usuario
 * (por ejemplo: número ya reservado, solicitud ya revisada, etc.).
 */
class ReglaNegocioException extends RuntimeException
{
}
