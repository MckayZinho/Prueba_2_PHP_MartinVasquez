<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\AdminSolicitudRequest;
use App\Services\AdminDashboardService;
use App\Services\SolicitudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(private SolicitudService $solicitudes)
    {
    }

    public function index(Request $request, AdminDashboardService $dashboard): View
    {
        $seccion = $request->query('seccion', 'solicitudes');
        if (!in_array($seccion, ['solicitudes', 'reservas'], true)) {
            $seccion = 'solicitudes';
        }

        return view('admin.dashboard', [
            'seccion' => $seccion,
            ...$dashboard->datos(),
        ]);
    }

    public function accionSolicitud(AdminSolicitudRequest $request): RedirectResponse
    {
        $accion = (string) $request->input('accion');
        $id = (int) $request->input('solicitud_id');

        try {
            if ($accion === 'rechazar') {
                $this->solicitudes->rechazar($id);

                return back()->with('mensaje', 'Solicitud #' . $id . ' rechazada correctamente.');
            }

            $this->solicitudes->aprobar($id);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('mensaje', '¡Solicitud #' . $id . ' aprobada correctamente! Los números quedaron registrados.');
    }
}
