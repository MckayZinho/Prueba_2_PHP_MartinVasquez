<?php

namespace Database\Seeders;

use App\Models\Participante;
use App\Models\Premio;
use App\Models\Reserva;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['usuario' => 'admin'],
            ['name' => 'Administrador', 'email' => 'admin@local.test', 'password' => Hash::make('1234'), 'rol' => 'admin', 'categoria' => 'admin']
        );

        $this->importPremios();
        $this->importUsuarios();
        $this->importSolicitudes();
        $this->importReservas();
        $this->importParticipantes();
    }

    private function readJson(string $file): array
    {
        $path = base_path('datos/' . $file);
        if (!is_file($path)) return [];
        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', (string)$content);
        $data = json_decode($content, true);
        return is_array($data) ? $data : [];
    }

    private function importPremios(): void
    {
        if (Premio::count() > 0) return;
        $items = $this->readJson('premios.json');
        if (empty($items)) {
            $items = [
                ['id'=>1,'nombre'=>'Notebook','descripcion'=>'Notebook gamer con tarjeta gráfica RTX 3050, 16 GB de RAM y SSD de 512 GB.','estado'=>'Disponible'],
                ['id'=>2,'nombre'=>'Audifonos','descripcion'=>'Audífonos gamer inalámbricos con micrófono y sonido envolvente.','estado'=>'Disponible'],
                ['id'=>3,'nombre'=>'Gift Card','descripcion'=>'Tarjeta de regalo por $50.000. Se puede usar en cualquier comercio.','estado'=>'Disponible'],
            ];
        }
        foreach ($items as $p) {
            Premio::updateOrCreate(['id' => $p['id'] ?? null], [
                'nombre' => $p['nombre'] ?? 'Premio',
                'descripcion' => $p['descripcion'] ?? '',
                'estado' => $p['estado'] ?? 'Disponible',
            ]);
        }
    }

    private function importUsuarios(): void
    {
        foreach ($this->readJson('usuarios.json') as $u) {
            $usuario = $u['usuario'] ?? null;
            if (!$usuario) continue;
            $exists = User::whereRaw('LOWER(usuario)=?', [mb_strtolower($usuario)])->first();
            $data = [
                'name' => $u['nombre'] ?? ($u['name'] ?? $usuario),
                'apellido' => $u['apellido'] ?? null,
                'ciudad' => $u['ciudad'] ?? null,
                'usuario' => $usuario,
                'email' => $u['email'] ?? null,
                'rol' => $u['rol'] ?? 'comprador',
                'categoria' => $u['categoria'] ?? 'posible comprador',
            ];
            if ($exists) { $exists->fill($data)->save(); continue; }
            $pass = $u['contrasena'] ?? $u['password'] ?? 'password123';
            // If not already hashed, hash it
            if (!str_starts_with($pass, '$2y$') && !str_starts_with($pass, '$argon2')) {
                $pass = Hash::make($pass);
            }
            $data['password'] = $pass;
            $data['id'] = $u['id'] ?? null;
            User::create($data);
        }
    }

    private function importSolicitudes(): void
    {
        foreach ($this->readJson('solicitudes.json') as $s) {
            $id = $s['id'] ?? null;
            if (!$id || Solicitud::find($id)) continue;
            $user = User::whereRaw('LOWER(usuario)=?', [mb_strtolower((string)($s['usuario'] ?? ''))])->first();
            Solicitud::create([
                'id' => $id,
                'user_id' => $user?->id ?? ($s['usuario_id'] ?? null),
                'nombre' => $s['nombre'] ?? '',
                'apellido' => $s['apellido'] ?? '',
                'ciudad' => $s['ciudad'] ?? '',
                'usuario' => $s['usuario'] ?? '',
                'cantidad' => $s['cantidad'] ?? 0,
                'precio_unitario' => $s['precio_unitario'] ?? 2000,
                'total' => $s['total'] ?? 0,
                'comprobante' => $s['comprobante'] ?? null,
                'numeros' => is_array($s['numeros'] ?? null) ? $s['numeros'] : [],
                'estado' => $s['estado'] ?? 'pendiente',
                'fecha_revision' => $s['fecha_revision'] ?? null,
                'created_at' => $s['fecha'] ?? now(),
                'updated_at' => $s['fecha'] ?? now(),
            ]);
        }
    }

    private function importReservas(): void
    {
        foreach ($this->readJson('numeros_rifa.json') as $r) {
            $n = (int)($r['numero'] ?? 0);
            if ($n < 1 || $n > 100) continue;
            Reserva::firstOrCreate(['numero' => $n], ['token' => $r['token'] ?? null]);
        }
    }

    private function importParticipantes(): void
    {
        foreach ($this->readJson('participantes.json') as $p) {
            $id = $p['id'] ?? null;
            if ($id && Participante::find($id)) continue;
            $user = User::whereRaw('LOWER(usuario)=?', [mb_strtolower((string)($p['usuario'] ?? ''))])->first();
            Participante::create([
                'id' => $id,
                'user_id' => $user?->id ?? ($p['usuario_id'] ?? null),
                'solicitud_id' => $p['solicitud_id'] ?? null,
                'nombre' => $p['nombre'] ?? '',
                'apellido' => $p['apellido'] ?? '',
                'ciudad' => $p['ciudad'] ?? '',
                'usuario' => $p['usuario'] ?? '',
                'numero_rifa' => $p['numero_rifa'] ?? null,
                'categoria' => $p['categoria'] ?? 'comprador',
            ]);
        }
    }
}
