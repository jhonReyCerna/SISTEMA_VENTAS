<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertDontSee('name="id_rol"', false);
    }

    public function test_new_users_register_as_vendedor_even_if_they_send_another_role(): void
    {
        $response = $this->post('/register', [
            'nombre' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'id_rol' => Role::where('nombre', 'Admin')->value('id_rol'),
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertSame('Vendedor', User::where('email', 'test@example.com')->first()->role->nombre);
    }

    public function test_admin_can_be_created_from_the_console(): void
    {
        $this->artisan('usuario:crear-admin')
            ->expectsQuestion('Nombre', 'Admin Test')
            ->expectsQuestion('Correo electrónico', 'admin@example.com')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'password')
            ->expectsQuestion('Repite la contraseña', 'password')
            ->assertSuccessful();

        $this->assertSame('Admin', User::where('email', 'admin@example.com')->first()->role->nombre);
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password']);
        $this->assertAuthenticated();
    }
}
