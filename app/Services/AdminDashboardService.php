<?php

namespace App\Services;

use App\Models\Participante;
use App\Models\Reserva;
use App\Models\Solicitud;
use App\Models\User;

/**
 * Prepara los datos agregados que consume el panel de administración.
 */
class AdminDashboardService
{
    public function datos(): array
    {
        $solicitudes = Solicitud::orderByDesc('id')->get();
        $reservas = Reserva::all();
        $numerosOcupados = $reservas
            ->mapWithKeys(fn ($reserva) => [(int) $reserva->numero => true])
            ->all();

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

        return compact('solicitudes', 'numerosOcupados', 'participantes', 'usuarios', 'stats');
    }
}
