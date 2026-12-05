<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ComprobanteService;
use App\Services\SolicitudService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ComprobanteController extends Controller
{
    public function __construct(
        private ComprobanteService $comprobantes,
        private SolicitudService $solicitudes,
    ) {
    }

    public function show(Request $request, string $archivo): Response
    {
        $nombre = $this->comprobantes->nombreSeguro($archivo);
        $ruta = $this->comprobantes->ruta($nombre);

        abort_unless($ruta !== null, 404);
        abort_unless($this->solicitudes->usuarioPuedeVerComprobante($request->user(), $nombre), 403);

        return response()->file($ruta);
    }
}
