<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Perfil del usuario: /settings (ProfileSettingsController).
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_de_perfil_se_muestra(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings')->assertOk();
    }

    public function test_la_informacion_del_perfil_se_puede_actualizar(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/settings', [
            'name'  => 'Usuario de Prueba',
            'email' => 'prueba@example.com',
            'phone' => '3001234567',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user->refresh();

        $this->assertSame('Usuario de Prueba', $user->name);
        $this->assertSame('prueba@example.com', $user->email);
        $this->assertSame('3001234567', $user->phone);
    }

    public function test_la_contrasena_se_puede_cambiar_desde_el_perfil(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/settings', [
            'name'                      => $user->name,
            'email'                     => $user->email,
            'phone'                     => '3001234567',
            'current_password'          => 'password',
            'new_password'              => 'NuevaClave123!',
            'new_password_confirmation' => 'NuevaClave123!',
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NuevaClave123!', $user->refresh()->password));
    }

    public function test_se_rechaza_el_cambio_de_contrasena_si_la_actual_es_incorrecta(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/settings')->put('/settings', [
            'name'                      => $user->name,
            'email'                     => $user->email,
            'phone'                     => '3001234567',
            'current_password'          => 'clave-incorrecta',
            'new_password'              => 'NuevaClave123!',
            'new_password_confirmation' => 'NuevaClave123!',
        ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/settings');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
