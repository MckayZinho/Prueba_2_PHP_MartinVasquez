<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutenticacionWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_muestra_la_pantalla_de_login(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee('Resuelve esta operación');
    }

    public function test_registro_crea_un_comprador_con_contrasena_hasheada(): void
    {
        $this->post('/register', [
            'nombre' => 'Nuevo',
            'apellido' => 'Comprador',
            'ciudad' => 'Concepción',
            'usuario' => 'nuevo_comprador',
            'contrasena' => 'password123',
            'contrasena_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $user = User::where('usuario', 'nuevo_comprador')->first();

        $this->assertNotNull($user);
        $this->assertSame('comprador', $user->rol);
        $this->assertSame('posible comprador', $user->categoria);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_registro_no_permite_usuarios_duplicados(): void
    {
        $this->crearUsuario(['usuario' => 'repetido']);

        $this->post('/register', [
            'nombre' => 'Otro',
            'apellido' => 'Usuario',
            'ciudad' => 'Temuco',
            'usuario' => 'repetido',
            'contrasena' => 'password123',
            'contrasena_confirmation' => 'password123',
        ])->assertSessionHasErrors('usuario');
    }

    public function test_login_con_captcha_ingresa_al_panel_del_comprador(): void
    {
        $user = $this->crearUsuario(['usuario' => 'comprador1']);

        $this->get('/login');
        $captcha = session('captcha_respuesta');

        $this->post('/login', [
            'usuario' => 'comprador1',
            'contrasena' => 'secreto123',
            'captcha' => $captcha,
        ])->assertRedirect(route('comprador.panel'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_del_administrador_fijo(): void
    {
        $this->get('/login');
        $captcha = session('captcha_respuesta');

        $this->post('/login', [
            'usuario' => 'admin',
            'contrasena' => '1234',
            'captcha' => $captcha,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['usuario' => 'admin', 'rol' => 'admin']);
    }

    public function test_captcha_incorrecto_no_autentica(): void
    {
        $this->crearUsuario(['usuario' => 'comprador1']);

        $this->get('/login');

        $this->post('/login', [
            'usuario' => 'comprador1',
            'contrasena' => 'secreto123',
            'captcha' => 0,
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_un_comprador_no_puede_entrar_al_panel_de_administracion(): void
    {
        $comprador = $this->crearUsuario();

        $this->actingAs($comprador)
            ->get('/admin')
            ->assertRedirect(route('comprador.panel'));
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/panel')->assertRedirect(route('login'));
    }

    public function test_cerrar_sesion(): void
    {
        $comprador = $this->crearUsuario();

        $this->actingAs($comprador)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
