<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Participante;
use Illuminate\Http\Request;

class ParticipanteController extends Controller
{
    public function index()
    {
        return response()->json(Participante::orderBy('id')->get());
    }

    public function store(Request $request)
    {
        $data = $request->json()->all();
        $nombre = is_string($data['nombre'] ?? null) ? trim($data['nombre']) : '';
        $apellido = is_string($data['apellido'] ?? null) ? trim($data['apellido']) : '';
        $ciudad = is_string($data['ciudad'] ?? null) ? trim($data['ciudad']) : '';
        $numeroRifa = $data['numero_rifa'] ?? null;

        $numeroOk = (is_int($numeroRifa) || (is_string($numeroRifa) && ctype_digit($numeroRifa)));
        if ($nombre === '' || $apellido === '' || $ciudad === '' || !$numeroOk || (int)$numeroRifa < 1 || (int)$numeroRifa > 100) {
            return response()->json(['error' => 'Debes enviar nombre, apellido, ciudad y un número de rifa válido.'], 400);
        }

        if (Participante::where('numero_rifa', (int)$numeroRifa)->exists()) {
            return response()->json(['error' => 'Ese número de rifa ya está asignado.'], 409);
        }

        $p = Participante::create([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'ciudad' => $ciudad,
            'numero_rifa' => (int)$numeroRifa,
            'categoria' => 'comprador',
        ]);

        return response()->json(['mensaje' => 'Participante registrado correctamente.', 'participante' => $p], 201);
    }

    public function update(Request $request)
    {
        $id = $request->input('id');
        $nombre = trim((string)$request->input('nombre', ''));
        $apellido = trim((string)$request->input('apellido', ''));
        $ciudad = trim((string)$request->input('ciudad', ''));

        if (!ctype_digit((string)$id) || (int)$id < 1) {
            return response()->json(['error' => 'Debes indicar un ID de participante válido.'], 400);
        }
        if ($nombre === '' || $apellido === '' || $ciudad === '' || mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100 || mb_strlen($ciudad) > 100) {
            return response()->json(['error' => 'Nombre, apellido y ciudad son obligatorios y no pueden superar los 100 caracteres.'], 400);
        }

        $p = Participante::find((int)$id);
        if (!$p) {
            return response()->json(['error' => 'No se encontró un participante con el ID indicado.'], 404);
        }

        $p->update(['nombre' => $nombre, 'apellido' => $apellido, 'ciudad' => $ciudad]);
        return response()->json([
            'mensaje' => 'Participante actualizado correctamente.',
            'participante' => ['id' => $p->id, 'nombre' => $p->nombre, 'apellido' => $p->apellido, 'ciudad' => $p->ciudad],
        ]);
    }

    public function destroy(Request $request)
    {
        $id = $request->query('id');
        if (!ctype_digit((string)$id) || (int)$id <= 0) {
            return response()->json(['error' => 'Debes indicar un ID válido en la URL.'], 400);
        }
        $p = Participante::find((int)$id);
        if (!$p) {
            return response()->json(['error' => 'No se encontró un participante con ese ID.'], 404);
        }
        $p->delete();
        return response()->json(['mensaje' => 'Participante eliminado correctamente.', 'id_eliminado' => (int)$id]);
    }
}
