<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Participante;
use Illuminate\Database\Eloquent\Collection;

/**
 * Búsqueda y mantenimiento de participantes, compartido por la web y la API.
 */
class ParticipanteService
{
    public function todos(): Collection
    {
        return Participante::orderBy('id')->get();
    }

    public function buscar(array $filtros): Collection
    {
        $nombre = trim((string) ($filtros['nombre'] ?? ''));
        $apellido = trim((string) ($filtros['apellido'] ?? ''));
        $ciudad = trim((string) ($filtros['ciudad'] ?? ''));
        $categoria = trim((string) ($filtros['categoria'] ?? ''));

        if ($nombre === '' && $apellido === '' && $ciudad === '' && $categoria === '') {
            return new Collection();
        }

        $query = Participante::query();
        if ($nombre !== '') {
            $query->where('nombre', 'like', "%{$nombre}%");
        }
        if ($apellido !== '') {
            $query->where('apellido', 'like', "%{$apellido}%");
        }
        if ($ciudad !== '') {
            $query->where('ciudad', 'like', "%{$ciudad}%");
        }
        if ($categoria !== '') {
            $query->where('categoria', 'like', "%{$categoria}%");
        }

        return $query->orderBy('id')->get();
    }

    public function registrar(array $datos): Participante
    {
        $numero = (int) $datos['numero_rifa'];

        if (Participante::where('numero_rifa', $numero)->exists()) {
            throw new ReglaNegocioException('Ese número de rifa ya está asignado.');
        }

        return Participante::create([
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'ciudad' => $datos['ciudad'],
            'numero_rifa' => $numero,
            'categoria' => 'comprador',
        ]);
    }

    public function actualizar(int $id, array $datos): ?Participante
    {
        $participante = Participante::find($id);
        if (!$participante) {
            return null;
        }

        $participante->update([
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'ciudad' => $datos['ciudad'],
        ]);

        return $participante;
    }

    public function eliminar(int $id): bool
    {
        $participante = Participante::find($id);
        if (!$participante) {
            return false;
        }

        $participante->delete();

        return true;
    }
}
