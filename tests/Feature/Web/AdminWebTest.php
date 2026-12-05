<?php

namespace Tests\Feature\Web;

use App\Models\Participante;
use App\Models\Reserva;
use App\Models\Solicitud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('comprobantes');
    }

    public function test_el_administrador_ve_el_panel(): void
    {
        $admin = $this->crearAdmin();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Panel de administración');
    }

    public function test_el_administrador_aprueba_una_solicitud_y_reserva_los_numeros(): void
    {
        $admin = $this->crearAdmin();
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, ['cantidad' => 2, 'numeros' => [3, 4]]);

        $this->actingAs($admin)
            ->post('/admin/solicitud', [
                'accion' => 'aprobar',
                'solicitud_id' => $solicitud->id,
            ])
            ->assertSessionHas('mensaje');

        $solicitud->refresh();
        $this->assertSame('aprobada', $solicitud->estado);
        $this->assertNotNull($solicitud->fecha_revision);

        $this->assertDatabaseHas('reservas', ['numero' => 3, 'token' => 'solicitud_' . $solicitud->id]);
        $this->assertDatabaseHas('reservas', ['numero' => 4, 'token' => 'solicitud_' . $solicitud->id]);
        $this->assertDatabaseHas('participantes', ['solicitud_id' => $solicitud->id, 'numero_rifa' => 3, 'categoria' => 'comprador']);
        $this->assertDatabaseHas('participantes', ['solicitud_id' => $solicitud->id, 'numero_rifa' => 4, 'categoria' => 'comprador']);
        $this->assertDatabaseHas('users', ['id' => $comprador->id, 'categoria' => 'comprador']);
    }

    public function test_el_administrador_rechaza_una_solicitud(): void
    {
        $admin = $this->crearAdmin();
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador);

        $this->actingAs($admin)
            ->post('/admin/solicitud', [
                'accion' => 'rechazar',
                'solicitud_id' => $solicitud->id,
            ])
            ->assertSessionHas('mensaje');

        $solicitud->refresh();
        $this->assertSame('rechazada', $solicitud->estado);
        $this->assertNotNull($solicitud->fecha_revision);
        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_no_aprueba_si_faltan_numeros(): void
    {
        $admin = $this->crearAdmin();
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, ['cantidad' => 2, 'numeros' => [3]]);

        $this->actingAs($admin)
            ->post('/admin/solicitud', [
                'accion' => 'aprobar',
                'solicitud_id' => $solicitud->id,
            ])
            ->assertSessionHas('error');

        $solicitud->refresh();
        $this->assertSame('pendiente', $solicitud->estado);
        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_no_aprueba_si_un_numero_ya_esta_reservado(): void
    {
        $admin = $this->crearAdmin();
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, ['cantidad' => 2, 'numeros' => [3, 4]]);
        Reserva::create(['numero' => 3, 'token' => 'otra_solicitud']);

        $this->actingAs($admin)
            ->post('/admin/solicitud', [
                'accion' => 'aprobar',
                'solicitud_id' => $solicitud->id,
            ])
            ->assertSessionHas('error');

        $solicitud->refresh();
        $this->assertSame('pendiente', $solicitud->estado);
        $this->assertDatabaseCount('reservas', 1);
    }

    public function test_no_se_puede_revisar_dos_veces_la_misma_solicitud(): void
    {
        $admin = $this->crearAdmin();
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, ['cantidad' => 1, 'numeros' => [5]]);

        $this->actingAs($admin)->post('/admin/solicitud', [
            'accion' => 'aprobar',
            'solicitud_id' => $solicitud->id,
        ]);

        $this->actingAs($admin)
            ->post('/admin/solicitud', [
                'accion' => 'rechazar',
                'solicitud_id' => $solicitud->id,
            ])
            ->assertSessionHas('error', 'Esta solicitud ya fue revisada.');
    }

    public function test_el_administrador_actualiza_un_participante(): void
    {
        $admin = $this->crearAdmin();
        $participante = Participante::create([
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'ciudad' => 'Santiago',
            'numero_rifa' => 10,
            'categoria' => 'comprador',
        ]);

        $this->actingAs($admin)
            ->postJson('/admin/participantes/actualizar', [
                'id' => $participante->id,
                'nombre' => 'Ana María',
                'apellido' => 'Pérez',
                'ciudad' => 'Valparaíso',
            ])
            ->assertOk()
            ->assertJsonPath('participante.nombre', 'Ana María')
            ->assertJsonPath('participante.ciudad', 'Valparaíso');
    }

    public function test_solo_el_dueno_o_un_admin_puede_ver_un_comprobante(): void
    {
        Storage::disk('comprobantes')->put('recibo.png', 'contenido');

        $admin = $this->crearAdmin();
        $dueno = $this->crearUsuario();
        $otro = $this->crearUsuario();
        $this->crearSolicitud($dueno, ['comprobante' => 'recibo.png']);

        $this->actingAs($admin)->get('/comprobantes/recibo.png')->assertOk();
        $this->actingAs($dueno)->get('/comprobantes/recibo.png')->assertOk();
        $this->actingAs($otro)->get('/comprobantes/recibo.png')->assertForbidden();
        $this->actingAs($dueno)->get('/comprobantes/inexistente.png')->assertNotFound();
    }

    public function test_un_comprador_no_puede_actualizar_participantes(): void
    {
        $comprador = $this->crearUsuario();
        $participante = Participante::create([
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'ciudad' => 'Santiago',
            'numero_rifa' => 11,
            'categoria' => 'comprador',
        ]);

        $this->actingAs($comprador)
            ->postJson('/admin/participantes/actualizar', [
                'id' => $participante->id,
                'nombre' => 'Hackeado',
                'apellido' => 'Pérez',
                'ciudad' => 'Santiago',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('participantes', ['id' => $participante->id, 'nombre' => 'Ana']);
    }

    public function test_la_pantalla_de_busqueda_filtra_participantes(): void
    {
        $admin = $this->crearAdmin();
        Participante::create([
            'nombre' => 'Buscado', 'apellido' => 'Pérez', 'ciudad' => 'Santiago',
            'numero_rifa' => 20, 'categoria' => 'comprador',
        ]);
        Participante::create([
            'nombre' => 'Otro', 'apellido' => 'Gómez', 'ciudad' => 'Temuco',
            'numero_rifa' => 21, 'categoria' => 'comprador',
        ]);

        $this->actingAs($admin)
            ->get('/buscar?nombre=Buscado')
            ->assertOk()
            ->assertSee('Buscado')
            ->assertDontSee('Otro');
    }
}
