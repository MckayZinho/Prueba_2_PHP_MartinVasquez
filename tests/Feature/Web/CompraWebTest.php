<?php

namespace Tests\Feature\Web;

use App\Models\Reserva;
use App\Models\Solicitud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompraWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('comprobantes');
    }

    public function test_el_comprador_puede_enviar_su_comprobante(): void
    {
        $comprador = $this->crearUsuario();

        $this->actingAs($comprador)
            ->post('/compra', [
                'cantidad' => 2,
                'comprobante' => $this->comprobantePng(),
            ])
            ->assertRedirect(route('comprador.rifa'));

        $solicitud = Solicitud::first();

        $this->assertNotNull($solicitud);
        $this->assertSame($comprador->id, $solicitud->user_id);
        $this->assertSame(2, (int) $solicitud->cantidad);
        $this->assertSame(4000, (int) $solicitud->total);
        $this->assertSame('pendiente', $solicitud->estado);
        $this->assertSame([], $solicitud->numeros);
        Storage::disk('comprobantes')->assertExists($solicitud->comprobante);
    }

    public function test_la_compra_valida_cantidad_y_comprobante(): void
    {
        $comprador = $this->crearUsuario();

        $this->actingAs($comprador)
            ->post('/compra', ['cantidad' => 0])
            ->assertSessionHasErrors(['cantidad', 'comprobante']);

        $this->assertDatabaseCount('solicitudes', 0);
    }

    public function test_no_permite_dos_solicitudes_pendientes(): void
    {
        $comprador = $this->crearUsuario();
        $this->crearSolicitud($comprador);

        $this->actingAs($comprador)
            ->post('/compra', [
                'cantidad' => 2,
                'comprobante' => $this->comprobantePng(),
            ])
            ->assertSessionHas('error', 'Ya tienes una solicitud pendiente de revisión. Espera a que el administrador la revise.');

        $this->assertDatabaseCount('solicitudes', 1);
    }

    public function test_seleccionar_y_guardar_los_numeros_de_la_rifa(): void
    {
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, ['cantidad' => 2, 'total' => 4000]);

        $this->actingAs($comprador);
        $this->session(['solicitud_id' => $solicitud->id]);

        $this->post('/rifa/seleccionar', ['numero' => 5])->assertRedirect(route('comprador.rifa'));
        $this->post('/rifa/seleccionar', ['numero' => 8])->assertRedirect(route('comprador.rifa'));

        $solicitud->refresh();
        $this->assertSame([5, 8], $solicitud->numeros);

        // Volver a pulsar un número seleccionado lo quita.
        $this->post('/rifa/seleccionar', ['numero' => 5])->assertRedirect(route('comprador.rifa'));
        $solicitud->refresh();
        $this->assertSame([8], $solicitud->numeros);

        // Se vuelve a agregar para poder guardar.
        $this->post('/rifa/seleccionar', ['numero' => 5]);
        $this->post('/rifa/guardar')
            ->assertRedirect(route('comprador.panel'))
            ->assertSessionHas('tipoMensaje', 'mensaje-exito');

        $solicitud->refresh();
        $this->assertSame([5, 8], $solicitud->numeros);
        $this->assertSame('pendiente', $solicitud->estado);
    }

    public function test_no_permite_seleccionar_un_numero_ya_reservado(): void
    {
        Reserva::create(['numero' => 9, 'token' => 'solicitud_1']);

        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador);

        $this->actingAs($comprador);
        $this->session(['solicitud_id' => $solicitud->id]);

        $this->post('/rifa/seleccionar', ['numero' => 9])
            ->assertSessionHas('mensaje', 'Ese número ya está reservado oficialmente.');

        $solicitud->refresh();
        $this->assertSame([], $solicitud->numeros);
    }

    public function test_no_permite_seleccionar_mas_numeros_que_los_comprados(): void
    {
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, ['cantidad' => 1, 'total' => 2000]);

        $this->actingAs($comprador);
        $this->session(['solicitud_id' => $solicitud->id]);

        $this->post('/rifa/seleccionar', ['numero' => 1]);
        $this->post('/rifa/seleccionar', ['numero' => 2])
            ->assertSessionHas('mensaje', 'Ya seleccionaste todos los números de tu compra. Quita uno para elegir otro.');

        $solicitud->refresh();
        $this->assertSame([1], $solicitud->numeros);
    }

    public function test_guardar_exige_la_cantidad_exacta_de_numeros(): void
    {
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, ['cantidad' => 2, 'total' => 4000]);

        $this->actingAs($comprador);
        $this->session(['solicitud_id' => $solicitud->id]);

        $this->post('/rifa/seleccionar', ['numero' => 3]);
        $this->post('/rifa/guardar')
            ->assertSessionHas('mensaje', 'Debes seleccionar exactamente 2 números antes de confirmar.');
    }

    public function test_el_comprador_ve_sus_solicitudes(): void
    {
        $comprador = $this->crearUsuario();
        $this->crearSolicitud($comprador);

        $this->actingAs($comprador)
            ->get('/mis-solicitudes')
            ->assertOk()
            ->assertSee('Solicitud #');
    }
}
