<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Participante;
use App\Models\Reserva;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de negocio del proceso de compra de números de rifa:
 * creación de la solicitud, selección de números y aprobación/rechazo.
 */
class SolicitudService
{
    public const PRECIO_UNITARIO = 2000;

    public function __construct(private ComprobanteService $comprobantes)
    {
    }

    public function crear(User $user, int $cantidad, UploadedFile $comprobante): Solicitud
    {
        $pendiente = Solicitud::where('user_id', $user->id)
            ->where('estado', 'pendiente')
            ->exists();

        if ($pendiente) {
            throw new ReglaNegocioException('Ya tienes una solicitud pendiente de revisión. Espera a que el administrador la revise.');
        }

        $archivo = $this->comprobantes->guardar($comprobante);

        try {
            return DB::transaction(fn () => Solicitud::create([
                'user_id' => $user->id,
                'nombre' => $user->name,
                'apellido' => $user->apellido,
                'ciudad' => $user->ciudad,
                'usuario' => $user->usuario,
                'cantidad' => $cantidad,
                'precio_unitario' => self::PRECIO_UNITARIO,
                'total' => $cantidad * self::PRECIO_UNITARIO,
                'comprobante' => $archivo,
                'numeros' => [],
                'estado' => 'pendiente',
            ]));
        } catch (\Throwable $e) {
            $this->comprobantes->eliminar($archivo);
            throw $e;
        }
    }

    public function activa(int $userId, ?int $solicitudId = null): ?Solicitud
    {
        $query = Solicitud::where('user_id', $userId)->where('estado', 'pendiente');
        if ($solicitudId) {
            $query->where('id', $solicitudId);
        }

        return $query->latest('id')->first();
    }

    public function alternarNumero(Solicitud $solicitud, int $numero): void
    {
        if ($numero < 1 || $numero > 100) {
            throw new ReglaNegocioException('Número inválido.');
        }

        $seleccionados = $this->numerosSeleccionados($solicitud);
        $indice = array_search($numero, $seleccionados, true);

        if ($indice !== false) {
            unset($seleccionados[$indice]);
            $solicitud->numeros = array_values($seleccionados);
            $solicitud->save();

            return;
        }

        if (Reserva::where('numero', $numero)->exists()) {
            throw new ReglaNegocioException('Ese número ya está reservado oficialmente.');
        }

        if (count($seleccionados) >= (int) $solicitud->cantidad) {
            throw new ReglaNegocioException('Ya seleccionaste todos los números de tu compra. Quita uno para elegir otro.');
        }

        $seleccionados[] = $numero;
        sort($seleccionados);
        $solicitud->numeros = array_values($seleccionados);
        $solicitud->save();
    }

    public function guardarNumeros(Solicitud $solicitud): void
    {
        $seleccionados = $this->numerosSeleccionados($solicitud);

        if (count($seleccionados) !== (int) $solicitud->cantidad) {
            throw new ReglaNegocioException('Debes seleccionar exactamente ' . $solicitud->cantidad . ' números antes de confirmar.');
        }

        $conflictos = Reserva::whereIn('numero', $seleccionados)->pluck('numero')->all();
        if (!empty($conflictos)) {
            throw new ReglaNegocioException('Algunos números ya fueron reservados oficialmente: ' . implode(', ', $conflictos) . '. Quita esos números y elige otros.');
        }

        $solicitud->numeros = $seleccionados;
        $solicitud->save();
    }

    public function aprobar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $solicitud = Solicitud::whereKey($id)->lockForUpdate()->first();

            if (!$solicitud) {
                throw new ReglaNegocioException('No se encontró la solicitud #' . $id . '.');
            }
            if ($solicitud->estado !== 'pendiente') {
                throw new ReglaNegocioException('Esta solicitud ya fue revisada.');
            }

            $numeros = $this->numerosSeleccionados($solicitud);

            if ($solicitud->cantidad < 1 || count($numeros) !== (int) $solicitud->cantidad) {
                throw new ReglaNegocioException('No se puede aprobar la solicitud #' . $id . ': debe tener exactamente ' . $solicitud->cantidad . ' números seleccionados.');
            }

            foreach ($numeros as $numero) {
                if ($numero < 1 || $numero > 100) {
                    throw new ReglaNegocioException('Los números seleccionados no son válidos.');
                }
            }

            $conflictos = Reserva::whereIn('numero', $numeros)->lockForUpdate()->pluck('numero')->all();
            if (!empty($conflictos)) {
                throw new ReglaNegocioException('No se puede aprobar porque estos números ya están reservados: ' . implode(', ', $conflictos) . '.');
            }

            foreach ($numeros as $numero) {
                Reserva::create(['numero' => $numero, 'token' => 'solicitud_' . $id]);
            }

            // Reutiliza un posible comprador existente antes de crear nuevos registros.
            $posible = Participante::where('usuario', $solicitud->usuario)
                ->where('categoria', 'posible comprador')
                ->first();

            foreach ($numeros as $numero) {
                $atributos = [
                    'user_id' => $solicitud->user_id,
                    'solicitud_id' => $solicitud->id,
                    'nombre' => (string) $solicitud->nombre,
                    'apellido' => (string) $solicitud->apellido,
                    'ciudad' => (string) $solicitud->ciudad,
                    'usuario' => (string) $solicitud->usuario,
                    'numero_rifa' => $numero,
                    'categoria' => 'comprador',
                ];

                if ($posible) {
                    $posible->fill($atributos)->save();
                    $posible = null;
                } else {
                    Participante::create($atributos);
                }
            }

            if ($solicitud->user_id) {
                User::whereKey($solicitud->user_id)->update(['categoria' => 'comprador']);
            }

            $solicitud->estado = 'aprobada';
            $solicitud->fecha_revision = now();
            $solicitud->save();
        });
    }

    public function rechazar(int $id): void
    {
        $solicitud = Solicitud::find($id);

        if (!$solicitud) {
            throw new ReglaNegocioException('No se encontró la solicitud #' . $id . '.');
        }
        if ($solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('Esta solicitud ya fue revisada.');
        }

        $solicitud->estado = 'rechazada';
        $solicitud->fecha_revision = now();
        $solicitud->save();
    }

    public function usuarioPuedeVerComprobante(User $user, string $archivo): bool
    {
        if ($user->rol === 'admin') {
            return true;
        }

        return Solicitud::where('user_id', $user->id)
            ->where('comprobante', $archivo)
            ->exists();
    }

    public function numerosOcupados(): array
    {
        return Reserva::pluck('numero')->map(fn ($numero) => (int) $numero)->all();
    }

    public function numerosSeleccionados(Solicitud $solicitud): array
    {
        $numeros = is_array($solicitud->numeros) ? $solicitud->numeros : [];
        $numeros = array_map('intval', $numeros);
        $numeros = array_values(array_unique($numeros));
        sort($numeros);

        return $numeros;
    }
}
