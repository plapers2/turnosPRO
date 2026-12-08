<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'cliente']);

        // La regla uncompromised() consulta la API de Have I Been Pwned.
        // Se simula la respuesta para no depender de internet.
        Http::fake();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_as_clients(): void
    {
        $response = $this->post('/register', [
            'name' => 'Usuario de Prueba',
            'email' => 'prueba@example.com',
            'phone' => '3001234567',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));

        $this->assertTrue(User::where('email', 'prueba@example.com')->first()->hasRole('cliente'));
    }

    public function test_registration_requires_a_strong_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Usuario de Prueba',
            'email' => 'prueba@example.com',
            'phone' => '3001234567',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
