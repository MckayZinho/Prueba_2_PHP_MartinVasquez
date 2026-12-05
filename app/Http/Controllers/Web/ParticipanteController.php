<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\UpdateParticipanteRequest;
use App\Services\ParticipanteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParticipanteController extends Controller
{
    public function __construct(private ParticipanteService $participantes)
    {
    }

    public function buscar(Request $request): View
    {
        $filtros = [
            'nombre' => trim((string) $request->query('nombre', '')),
            'apellido' => trim((string) $request->query('apellido', '')),
            'ciudad' => trim((string) $request->query('ciudad', '')),
            'categoria' => trim((string) $request->query('categoria', '')),
        ];

        $resultados = $this->participantes->buscar($filtros);

        return view('admin.buscar', [
            ...$filtros,
            'resultados' => $resultados,
        ]);
    }

    public function actualizar(UpdateParticipanteRequest $request): JsonResponse
    {
        $participante = $this->participantes->actualizar(
            (int) $request->input('id'),
            $request->validated()
        );

        if (!$participante) {
            return response()->json(['error' => 'No se encontró un participante con el ID indicado.'], 404);
        }

        return response()->json([
            'mensaje' => 'Participante actualizado correctamente.',
            'participante' => [
                'id' => $participante->id,
                'nombre' => $participante->nombre,
                'apellido' => $participante->apellido,
                'ciudad' => $participante->ciudad,
            ],
        ]);
    }
}
