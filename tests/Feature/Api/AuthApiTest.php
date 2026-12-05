<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_devuelve_un_token_jwt(): void
    {
        $user = $this->crearUsuario(['usuario' => 'comprador1']);

        $response = $this->postJson('/api/login', [
            'usuario' => 'comprador1',
            'contrasena' => 'secreto123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['mensaje', 'usuario', 'token', 'token_type', 'expires_in'])
            ->assertJsonPath('usuario', $user->usuario)
            ->assertJsonPath('token_type', 'Bearer');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_rechaza_credenciales_invalidas(): void
    {
        $this->crearUsuario(['usuario' => 'comprador1']);

        $this->postJson('/api/login', [
            'usuario' => 'comprador1',
            'contrasena' => 'incorrecta',
        ])->assertStatus(401)
            ->assertJsonPath('error', 'Usuario o contraseña incorrectos.');
    }

    public function test_el_administrador_fijo_puede_autenticarse_sin_seed(): void
    {
        $this->assertDatabaseMissing('users', ['usuario' => 'admin']);

        $response = $this->postJson('/api/login', [
            'usuario' => 'admin',
            'contrasena' => '1234',
        ]);

        $response->assertOk()->assertJsonPath('usuario', 'admin');
        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', ['usuario' => 'admin', 'rol' => 'admin']);
    }

    public function test_login_valida_los_campos_requeridos(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(400)
            ->assertJsonPath('error', 'Debes enviar usuario y contraseña.');
    }

    public function test_los_endpoints_protegidos_requieren_token(): void
    {
        $this->getJson('/api/participantes')
            ->assertStatus(401)
            ->assertJsonPath('error', 'Token JWT requerido.');

        $this->getJson('/api/premios')->assertStatus(401);
    }

    public function test_un_token_invalido_es_rechazado(): void
    {
        $this->withHeader('Authorization', 'Bearer token-invalido')
            ->getJson('/api/participantes')
            ->assertStatus(401)
            ->assertJsonPath('error', 'Token JWT inválido o expirado.');
    }

    public function test_un_token_valido_permite_consumir_la_api_y_cerrar_sesion(): void
    {
        $this->crearUsuario(['usuario' => 'comprador1']);

        $token = $this->postJson('/api/login', [
            'usuario' => 'comprador1',
            'contrasena' => 'secreto123',
        ])->json('token');

        $this->withToken($token)->getJson('/api/participantes')->assertOk();

        $this->withToken($token)
            ->getJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('mensaje', 'Sesión cerrada correctamente.');
    }
}
