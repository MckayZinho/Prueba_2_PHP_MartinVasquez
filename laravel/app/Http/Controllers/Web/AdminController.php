<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Participante;
use App\Models\Reserva;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $seccion = $request->query('seccion', 'solicitudes');
        if (!in_array($seccion, ['solicitudes', 'reservas'], true)) $seccion = 'solicitudes';

        $solicitudes = Solicitud::orderByDesc('id')->get();
        $reservas = Reserva::all();
        $numerosOcupados = [];
        foreach ($reservas as $r) { $numerosOcupados[(int)$r->numero] = true; }

        $participantes = Participante::orderBy('id')->get();
        $usuarios = User::orderBy('id')->get();

        $stats = [
            'pendientes' => $solicitudes->where('estado', 'pendiente')->count(),
            'aprobadas' => $solicitudes->where('estado', 'aprobada')->count(),
            'rechazadas' => $solicitudes->where('estado', 'rechazada')->count(),
            'montoAprobado' => $solicitudes->where('estado', 'aprobada')->sum('total'),
            'ocupados' => count($numerosOcupados),
            'disponibles' => 100 - count($numerosOcupados),
        ];

        return view('admin.dashboard', compact('seccion','solicitudes','numerosOcupados','participantes','usuarios','stats'));
    }

    public function accionSolicitud(Request $request)
    {
        $data = $request->validate([
            'accion' => ['required','in:aprobar,rechazar'],
            'solicitud_id' => ['required','integer','min:1'],
        ]);
        $accion = $data['accion'];
        $id = (int)$data['solicitud_id'];

        if ($accion === 'rechazar') {
            $sol = Solicitud::find($id);
            if (!$sol) return back()->with('error', 'No se encontró la solicitud #' . $id . '.');
            if ($sol->estado !== 'pendiente') return back()->with('error', 'Esta solicitud ya fue revisada.');
            $sol->estado = 'rechazada';
            $sol->fecha_revision = now();
            $sol->save();
            return back()->with('mensaje', 'Solicitud #' . $id . ' rechazada correctamente.');
        }

        try {
            DB::transaction(function () use ($id) {
                $sol = Solicitud::where('id', $id)->lockForUpdate()->first();
                if (!$sol) throw new \RuntimeException('No se encontró la solicitud #' . $id . '.');
                if ($sol->estado !== 'pendiente') throw new \RuntimeException('Esta solicitud ya fue revisada.');

                $numeros = is_array($sol->numeros) ? array_values(array_unique(array_map('intval', $sol->numeros))) : [];
                if ($sol->cantidad < 1 || count($numeros) !== (int)$sol->cantidad) {
                    throw new \RuntimeException('No se puede aprobar la solicitud #' . $id . ': debe tener exactamente ' . $sol->cantidad . ' números seleccionados.');
                }
                foreach ($numeros as $n) {
                    if ($n < 1 || $n > 100) throw new \RuntimeException('Los números seleccionados no son válidos.');
                }

                $conflictos = Reserva::whereIn('numero', $numeros)->lockForUpdate()->pluck('numero')->all();
                if (!empty($conflictos)) {
                    throw new \RuntimeException('No se puede aprobar porque estos números ya están reservados: ' . implode(', ', $conflictos) . '.');
                }

                foreach ($numeros as $n) {
                    Reserva::create(['numero' => $n, 'token' => 'solicitud_' . $id]);
                }

                // Reusar posible comprador si existe
                $posible = Participante::where('usuario', $sol->usuario)->where('categoria', 'posible comprador')->first();
                foreach ($numeros as $n) {
                    $attrs = [
                        'user_id' => $sol->user_id,
                        'solicitud_id' => $sol->id,
                        'nombre' => (string)$sol->nombre,
                        'apellido' => (string)$sol->apellido,
                        'ciudad' => (string)$sol->ciudad,
                        'usuario' => (string)$sol->usuario,
                        'numero_rifa' => $n,
                        'categoria' => 'comprador',
                    ];
                    if ($posible) {
                        $posible->fill($attrs)->save();
                        $posible = null;
                    } else {
                        Participante::create($attrs);
                    }
                }

                if ($sol->user_id) {
                    User::where('id', $sol->user_id)->update(['categoria' => 'comprador']);
                }
                $sol->estado = 'aprobada';
                $sol->fecha_revision = now();
                $sol->save();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('mensaje', '¡Solicitud #' . $id . ' aprobada correctamente! Los números quedaron registrados.');
    }
}
