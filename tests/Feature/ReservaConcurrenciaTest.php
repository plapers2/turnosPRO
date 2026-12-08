<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reservas en un mismo horario: BookingController@store (POST /booking/store).
 *
 * El método crea las citas dentro de una transacción con lockForUpdate() y
 * rechaza cualquier cita que se cruce con otra del mismo profesional.
 */
class ReservaConcurrenciaTest extends TestCase
{
    use RefreshDatabase;

    private User $profesional;
    private User $cliente1;
    private User $cliente2;
    private Company $empresa;
    private Service $servicio;
    private string $fecha;

    protected function setUp(): void
    {
        parent::setUp();

        $tipoId = DB::table('type_companies')->insertGetId([
            'name'       => 'Tipo de prueba',
            'logo'       => 'test.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->empresa = Company::factory()->create(['type_company_id' => $tipoId]);

        // Servicio de 60 minutos
        $this->servicio = Service::factory()->create([
            'company_id' => $this->empresa->id,
            'duration'   => 60,
        ]);

        // Profesional de la empresa que atiende el servicio
        $this->profesional = User::factory()->create();
        $this->empresa->users()->attach($this->profesional->id);
        $this->profesional->services()->attach($this->servicio->id);

        // Dos clientes distintos
        Role::create(['name' => 'cliente']);
        $this->cliente1 = User::factory()->create();
        $this->cliente2 = User::factory()->create();
        $this->cliente1->assignRole('cliente');
        $this->cliente2->assignRole('cliente');

        // Lunes de la próxima semana: siempre en el futuro
        $this->fecha = now()->addWeek()->startOfWeek()->toDateString();
    }

    private function reservar(User $cliente, string $hora)
    {
        return $this->actingAs($cliente)->post(route('appointments.store'), [
            'company_id'   => $this->empresa->id,
            'fecha'        => $this->fecha,
            'asignaciones' => [[
                'service_id'  => $this->servicio->id,
                'user_id'     => $this->profesional->id,
                'hora_inicio' => $hora,
            ]],
        ]);
    }

    #[Test]
    public function solo_una_reserva_gana_cuando_dos_clientes_reservan_el_mismo_horario(): void
    {
        // Los mensajes flash se verifican después de cada petición: la sesión es compartida.
        $this->reservar($this->cliente1, '10:00')
            ->assertRedirect(route('appointment.index'))
            ->assertSessionHas('success');

        $this->reservar($this->cliente2, '10:00')
            ->assertSessionHas('error', 'Un horario fue reservado mientras confirmabas. Por favor selecciona otro.');

        $this->assertDatabaseCount('appointments', 1);
    }

    #[Test]
    public function dos_reservas_en_horarios_distintos_se_guardan(): void
    {
        $this->reservar($this->cliente1, '10:00')->assertSessionHas('success');
        $this->reservar($this->cliente2, '12:00')->assertSessionHas('success');

        $this->assertDatabaseCount('appointments', 2);
    }

    #[Test]
    public function una_reserva_que_se_cruza_parcialmente_tambien_se_rechaza(): void
    {
        // Primera cita: 10:00 - 11:00
        $this->reservar($this->cliente1, '10:00')->assertSessionHas('success');

        // Segunda cita: 10:30 - 11:30, se cruza con la primera
        $this->reservar($this->cliente2, '10:30')->assertSessionHas('error');

        $this->assertDatabaseCount('appointments', 1);
    }

    #[Test]
    public function no_se_puede_reservar_en_un_horario_que_ya_paso(): void
    {
        $this->fecha = now()->subDay()->toDateString();

        $this->reservar($this->cliente1, '10:00')->assertSessionHas('error');

        $this->assertDatabaseCount('appointments', 0);
    }
}
