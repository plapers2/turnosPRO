<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_raiz_redirige_a_los_invitados_al_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_la_raiz_redirige_al_master_a_su_panel(): void
    {
        Role::create(['name' => 'master']);
        $master = User::factory()->create();
        $master->assignRole('master');

        $this->actingAs($master)->get('/')->assertRedirect(route('master.index'));
    }

    public function test_la_ruta_de_prueba_de_correos_no_esta_expuesta_fuera_de_local(): void
    {
        $this->get('/test-all-mails')->assertNotFound();
    }
}
