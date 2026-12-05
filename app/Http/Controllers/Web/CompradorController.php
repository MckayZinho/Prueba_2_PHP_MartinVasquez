<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\CompraRequest;
use App\Models\Premio;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CompradorController extends Controller
{
    public function __construct(private SolicitudService $solicitudes)
    {
    }

    public function panel(): View
    {
        $premios = Premio::orderBy('id')->get();
        $ocupadosMap = array_fill_keys($this->solicitudes->numerosOcupados(), true);

        return view('comprador.panel', compact('premios', 'ocupadosMap'));
    }

    public function compraForm(): View
    {
        return view('comprador.compra', ['error' => session('error')]);
    }

    public function compraSubmit(CompraRequest $request): RedirectResponse
    {
        try {
            $solicitud = $this->solicitudes->crear(
                $request->user(),
                (int) $request->input('cantidad'),
                $request->file('comprobante')
            );
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        session([
            'solicitud_id' => $solicitud->id,
            'cantidad_comprada' => $solicitud->cantidad,
            'compra_activa' => true,
        ]);

        return redirect()->route('comprador.rifa');
    }

    public function rifa(): View|RedirectResponse
    {
        $solicitud = $this->solicitudes->activa(
            Auth::id(),
            session('solicitud_id')
        );

        if (!$solicitud) {
            return redirect()->route('comprador.panel')->with('error', 'No hay compra activa.');
        }

        $ocupados = array_fill_keys($this->solicitudes->numerosOcupados(), true);

        return view('comprador.rifa', [
            'solicitud' => $solicitud,
            'ocupados' => $ocupados,
            'seleccionados' => $this->solicitudes->numerosSeleccionados($solicitud),
        ]);
    }

    public function rifaSeleccionar(Request $request): RedirectResponse|JsonResponse
    {
        $solicitud = $this->solicitudes->activa(Auth::id(), session('solicitud_id'));

        if (!$solicitud) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'No hay una compra activa.'], 409);
            }

            return redirect()->route('comprador.panel')->with('error', 'No hay compra activa.');
        }

        try {
            $this->solicitudes->alternarNumero($solicitud, (int) $request->input('numero'));
        } catch (ReglaNegocioException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => $e->getMessage(),
                    'seleccionados' => $this->solicitudes->numerosSeleccionados($solicitud),
                    'cantidad' => (int) $solicitud->cantidad,
                    'ocupados' => $this->solicitudes->numerosOcupados(),
                ], 422);
            }

            return back()->with('mensaje', $e->getMessage())->with('tipoMensaje', 'mensaje-error');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'seleccionados' => $this->solicitudes->numerosSeleccionados($solicitud),
                'cantidad' => (int) $solicitud->cantidad,
            ]);
        }

        return redirect()->route('comprador.rifa');
    }

    public function rifaGuardar(): RedirectResponse
    {
        $solicitud = $this->solicitudes->activa(Auth::id(), session('solicitud_id'));

        if (!$solicitud) {
            return redirect()->route('comprador.panel');
        }

        try {
            $this->solicitudes->guardarNumeros($solicitud);
        } catch (ReglaNegocioException $e) {
            return back()->with('mensaje', $e->getMessage());
        }

        return redirect()->route('comprador.panel')
            ->with('mensaje', '¡Números guardados! Tu solicitud sigue pendiente de revisión. Todavía no están reservados oficialmente.')
            ->with('tipoMensaje', 'mensaje-exito');
    }

    public function misSolicitudes(): View
    {
        $solicitudes = Solicitud::where('user_id', Auth::id())->orderByDesc('id')->get();

        return view('comprador.mis_solicitudes', compact('solicitudes'));
    }
}
