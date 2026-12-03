<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Participante;
use Illuminate\Http\Request;

class ParticipanteController extends Controller
{
    public function buscar(Request $request)
    {
        $nombre = trim((string)$request->query('nombre', ''));
        $apellido = trim((string)$request->query('apellido', ''));
        $ciudad = trim((string)$request->query('ciudad', ''));
        $categoria = trim((string)$request->query('categoria', ''));

        $q = Participante::query();
        if ($nombre !== '') $q->where('nombre', 'like', "%{$nombre}%");
        if ($apellido !== '') $q->where('apellido', 'like', "%{$apellido}%");
        if ($ciudad !== '') $q->where('ciudad', 'like', "%{$ciudad}%");
        if ($categoria !== '') $q->where('categoria', 'like', "%{$categoria}%");
        $resultados = ($nombre !== '' || $apellido !== '' || $ciudad !== '' || $categoria !== '') ? $q->orderBy('id')->get() : collect();

        return view('admin.buscar', compact('nombre','apellido','ciudad','categoria','resultados'));
    }

    public function actualizar(Request $request)
    {
        $data = $request->validate([
            'id' => ['required','integer','min:1'],
            'nombre' => ['required','string','max:100'],
            'apellido' => ['required','string','max:100'],
            'ciudad' => ['required','string','max:100'],
        ]);
        $p = Participante::find($data['id']);
        if (!$p) return response()->json(['error' => 'No se encontró un participante con el ID indicado.'], 404);
        $p->update(['nombre'=>$data['nombre'],'apellido'=>$data['apellido'],'ciudad'=>$data['ciudad']]);
        return response()->json([
            'mensaje' => 'Participante actualizado correctamente.',
            'participante' => ['id'=>$p->id,'nombre'=>$p->nombre,'apellido'=>$p->apellido,'ciudad'=>$p->ciudad],
        ]);
    }
}
