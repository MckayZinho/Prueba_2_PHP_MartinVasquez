<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreParticipanteRequest;
use App\Http\Requests\Api\UpdateParticipanteRequest;
use App\Services\ParticipanteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParticipanteController extends Controller
{
    public function __construct(private ParticipanteService $participantes)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->participantes->todos());
    }

    public function store(StoreParticipanteRequest $request): JsonResponse
    {
        try {
            $participante = $this->participantes->registrar($request->validated());
        } catch (ReglaNegocioException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }

        return response()->json([
            'mensaje' => 'Participante registrado correctamente.',
            'participante' => $participante,
        ], 201);
    }

    public function update(UpdateParticipanteRequest $request): JsonResponse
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

    public function destroy(Request $request): JsonResponse
    {
        $id = $request->query('id');

        if (!ctype_digit((string) $id) || (int) $id <= 0) {
            return response()->json(['error' => 'Debes indicar un ID válido en la URL.'], 400);
        }

        if (!$this->participantes->eliminar((int) $id)) {
            return response()->json(['error' => 'No se encontró un participante con ese ID.'], 404);
        }

        return response()->json([
            'mensaje' => 'Participante eliminado correctamente.',
            'id_eliminado' => (int) $id,
        ]);
    }
}
