<?php

namespace Tests\Feature\Api;

use App\Models\Premio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipanteApiTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        $this->crearUsuario(['usuario' => 'comprador1']);

        return $this->postJson('/api/login', [
            'usuario' => 'comprador1',
            'contrasena' => 'secreto123',
        ])->json('token');
    }

    public function test_crud_completo_de_participantes(): void
    {
        $token = $this->token();

        $crear = $this->withToken($token)->postJson('/api/registrar_participante', [
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'ciudad' => 'Santiago',
            'numero_rifa' => 7,
        ]);

        $crear->assertStatus(201)
            ->assertJsonPath('mensaje', 'Participante registrado correctamente.')
            ->assertJsonPath('participante.numero_rifa', 7);

        $id = $crear->json('participante.id');

        $this->withToken($token)
            ->getJson('/api/participantes')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $id);

        $this->withToken($token)->postJson('/api/actualizar_participante', [
            'id' => $id,
            'nombre' => 'Ana María',
            'apellido' => 'Pérez',
            'ciudad' => 'Valparaíso',
        ])->assertOk()
            ->assertJsonPath('participante.nombre', 'Ana María')
            ->assertJsonPath('participante.ciudad', 'Valparaíso');

        $this->withToken($token)
            ->getJson('/api/eliminar_participante?id=' . $id)
            ->assertOk()
            ->assertJsonPath('id_eliminado', $id);

        $this->assertDatabaseMissing('participantes', ['id' => $id]);
    }

    public function test_no_permite_registrar_un_numero_de_rifa_duplicado(): void
    {
        $token = $this->token();

        $payload = [
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'ciudad' => 'Santiago',
            'numero_rifa' => 9,
        ];

        $this->withToken($token)->postJson('/api/registrar_participante', $payload)->assertStatus(201);

        $this->withToken($token)
            ->postJson('/api/registrar_participante', $payload)
            ->assertStatus(409)
            ->assertJsonPath('error', 'Ese número de rifa ya está asignado.');
    }

    public function test_valida_los_datos_del_participante(): void
    {
        $token = $this->token();

        $this->withToken($token)
            ->postJson('/api/registrar_participante', [
                'nombre' => '',
                'apellido' => '',
                'ciudad' => '',
                'numero_rifa' => 0,
            ])
            ->assertStatus(400)
            ->assertJsonPath('error', 'Debes enviar nombre, apellido, ciudad y un número de rifa válido.');
    }

    public function test_eliminar_exige_un_id_valido_y_existente(): void
    {
        $token = $this->token();

        $this->withToken($token)
            ->getJson('/api/eliminar_participante?id=abc')
            ->assertStatus(400);

        $this->withToken($token)
            ->getJson('/api/eliminar_participante?id=999')
            ->assertStatus(404);
    }

    public function test_lista_de_premios(): void
    {
        Premio::create([
            'nombre' => 'Notebook',
            'descripcion' => 'Notebook gamer',
            'estado' => 'Disponible',
        ]);

        $token = $this->token();

        $this->withToken($token)
            ->getJson('/api/premios')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Notebook');
    }
}
