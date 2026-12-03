<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Premio;
use App\Models\Reserva;
use App\Models\Solicitud;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompradorController extends Controller
{
    public function panel()
    {
        $premios = Premio::orderBy('id')->get();
        $ocupados = Reserva::pluck('numero')->all();
        $ocupadosMap = array_fill_keys($ocupados, true);
        return view('comprador.panel', compact('premios', 'ocupadosMap'));
    }

    public function compraForm()
    {
        return view('comprador.compra', ['error' => session('error')]);
    }

    public function compraSubmit(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'cantidad' => ['required','integer','min:1','max:100'],
            'comprobante' => ['required','file','image','max:5120','mimes:jpg,jpeg,png,webp,gif'],
        ]);

        $pendiente = Solicitud::where('user_id', $user->id)->where('estado', 'pendiente')->exists();
        if ($pendiente) {
            return back()->withInput()->with('error', 'Ya tienes una solicitud pendiente de revisión. Espera a que el administrador la revise.');
        }

        $file = $request->file('comprobante');
        $nombreArchivo = Str::random(32) . '.' . $file->getClientOriginalExtension();
        $destDir = base_path('../comprobantes');
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        $file->move($destDir, $nombreArchivo);

        $cantidad = (int)$request->input('cantidad');
        $sol = Solicitud::create([
            'user_id' => $user->id,
            'nombre' => $user->name,
            'apellido' => $user->apellido,
            'ciudad' => $user->ciudad,
            'usuario' => $user->usuario,
            'cantidad' => $cantidad,
            'precio_unitario' => 2000,
            'total' => $cantidad * 2000,
            'comprobante' => $nombreArchivo,
            'numeros' => [],
            'estado' => 'pendiente',
        ]);

        session([
            'solicitud_id' => $sol->id,
            'cantidad_comprada' => $cantidad,
            'compra_activa' => true,
        ]);

        return redirect()->route('comprador.rifa');
    }

    public function rifa()
    {
        $user = Auth::user();
        $sol = $this->solicitudActiva($user->id);
        if (!$sol) return redirect()->route('comprador.panel')->with('error', 'No hay compra activa.');
        $reservas = Reserva::pluck('numero')->all();
        $ocupados = array_fill_keys($reservas, true);
        $seleccionados = is_array($sol->numeros) ? array_values(array_map('intval', $sol->numeros)) : [];
        return view('comprador.rifa', [
            'solicitud' => $sol,
            'ocupados' => $ocupados,
            'seleccionados' => $seleccionados,
            'mensaje' => session('mensaje'),
            'tipoMensaje' => session('tipoMensaje', 'mensaje-error'),
        ]);
    }

    public function rifaSeleccionar(Request $request)
    {
        $user = Auth::user();
        $sol = $this->solicitudActiva($user->id);
        if (!$sol) return redirect()->route('comprador.panel');
        $numero = (int)$request->input('numero');
        if ($numero < 1 || $numero > 100) return back()->with('mensaje', 'Número inválido.');

        $seleccionados = is_array($sol->numeros) ? array_values(array_map('intval', $sol->numeros)) : [];
        $idx = array_search($numero, $seleccionados, true);
        if ($idx !== false) {
            unset($seleccionados[$idx]);
            $sol->numeros = array_values($seleccionados);
            $sol->save();
            return redirect()->route('comprador.rifa');
        }

        if (Reserva::where('numero', $numero)->exists()) {
            return back()->with('mensaje', 'Ese número ya está reservado oficialmente.');
        }
        if (count($seleccionados) >= $sol->cantidad) {
            return back()->with('mensaje', 'Ya seleccionaste todos los números de tu compra. Quita uno para elegir otro.');
        }
        $seleccionados[] = $numero;
        sort($seleccionados);
        $sol->numeros = array_values($seleccionados);
        $sol->save();
        return redirect()->route('comprador.rifa');
    }

    public function rifaGuardar(Request $request)
    {
        $user = Auth::user();
        $sol = $this->solicitudActiva($user->id);
        if (!$sol) return redirect()->route('comprador.panel');
        $seleccionados = is_array($sol->numeros) ? array_values(array_unique(array_map('intval', $sol->numeros))) : [];
        sort($seleccionados);
        if (count($seleccionados) !== (int)$sol->cantidad) {
            return back()->with('mensaje', 'Debes seleccionar exactamente ' . $sol->cantidad . ' números antes de confirmar.');
        }
        $conflictos = Reserva::whereIn('numero', $seleccionados)->pluck('numero')->all();
        if (!empty($conflictos)) {
            return back()->with('mensaje', 'Algunos números ya fueron reservados oficialmente: ' . implode(', ', $conflictos) . '. Quita esos números y elige otros.');
        }
        $sol->numeros = $seleccionados;
        $sol->save();
        return back()->with('mensaje', '¡Números guardados! Tu solicitud sigue pendiente de revisión. Todavía no están reservados oficialmente.')->with('tipoMensaje', 'mensaje-exito');
    }

    public function misSolicitudes()
    {
        $solicitudes = Solicitud::where('user_id', Auth::id())->orderByDesc('id')->get();
        return view('comprador.mis_solicitudes', compact('solicitudes'));
    }

    private function solicitudActiva(int $userId): ?Solicitud
    {
        $id = session('solicitud_id');
        $q = Solicitud::where('user_id', $userId)->where('estado', 'pendiente');
        if ($id) $q->where('id', $id);
        return $q->latest('id')->first();
    }
}
