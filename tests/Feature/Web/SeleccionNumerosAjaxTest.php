<?php

namespace Tests\Feature\Web;

use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeleccionNumerosAjaxTest extends TestCase
{
    use RefreshDatabase;

    private function prepararSolicitud(int $cantidad = 2, array $numeros = []): array
    {
        $comprador = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($comprador, [
            'cantidad' => $cantidad,
            'total' => $cantidad * 2000,
            'numeros' => $numeros,
        ]);

        $this->actingAs($comprador);
        $this->session(['solicitud_id' => $solicitud->id]);

        return [$comprador, $solicitud];
    }

    public function test_seleccionar_numero_por_ajax_devuelve_el_estado_sin_recargar(): void
    {
        [, $solicitud] = $this->prepararSolicitud();

        $this->postJson('/rifa/seleccionar', ['numero' => 7])
            ->assertOk()
            ->assertJsonPath('cantidad', 2)
            ->assertJsonPath('seleccionados', [7]);

        $this->assertSame([7], $solicitud->fresh()->numeros);

        // Volver a pulsarlo lo quita y el estado se refleja al instante.
        $this->postJson('/rifa/seleccionar', ['numero' => 7])
            ->assertOk()
            ->assertJsonPath('seleccionados', []);

        $this->assertSame([], $solicitud->fresh()->numeros);
    }

    public function test_ajax_avisa_cuando_el_numero_esta_reservado(): void
    {
        [, $solicitud] = $this->prepararSolicitud();

        Reserva::create(['numero' => 9, 'token' => 'otra_solicitud']);

        $this->postJson('/rifa/seleccionar', ['numero' => 9])
            ->assertStatus(422)
            ->assertJsonPath('error', 'Ese número ya está reservado oficialmente.')
            ->assertJsonPath('ocupados', [9])
            ->assertJsonPath('seleccionados', []);

        $this->assertSame([], $solicitud->fresh()->numeros);
    }

    public function test_ajax_avisa_cuando_ya_selecciono_todos_los_numeros(): void
    {
        [, $solicitud] = $this->prepararSolicitud(cantidad: 1);

        $this->postJson('/rifa/seleccionar', ['numero' => 3])
            ->assertOk()
            ->assertJsonPath('seleccionados', [3]);

        $this->postJson('/rifa/seleccionar', ['numero' => 4])
            ->assertStatus(422)
            ->assertJsonPath('error', 'Ya seleccionaste todos los números de tu compra. Quita uno para elegir otro.')
            ->assertJsonPath('seleccionados', [3]);

        $this->assertSame([3], $solicitud->fresh()->numeros);
    }

    public function test_ajax_sin_compra_activa_responde_conflicto(): void
    {
        $comprador = $this->crearUsuario();
        $this->actingAs($comprador);

        $this->postJson('/rifa/seleccionar', ['numero' => 5])
            ->assertStatus(409)
            ->assertJsonPath('error', 'No hay una compra activa.');
    }

    public function test_el_post_normal_sigue_funcionando_sin_javascript(): void
    {
        [, $solicitud] = $this->prepararSolicitud();

        $this->post('/rifa/seleccionar', ['numero' => 5])
            ->assertRedirect(route('comprador.rifa'));

        $this->assertSame([5], $solicitud->fresh()->numeros);
    }
}
