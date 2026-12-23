<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_ingresar_no_se_ve_nada(): void
    {
        foreach (['/agenda', '/eventos', '/clientes', '/ingresos', '/configuracion'] as $ruta) {
            $this->get($ruta)->assertRedirect('/ingresar');
        }
    }

    public function test_ingresa_y_sale(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@salon.test', 'password' => 'clave-segura']);

        $this->post('/ingresar', ['email' => 'ana@salon.test', 'password' => 'otra'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/ingresar', ['email' => 'ana@salon.test', 'password' => 'clave-segura'])->assertRedirect('/agenda');
        $this->assertAuthenticatedAs($usuario);

        $this->post('/salir')->assertRedirect('/ingresar');
        $this->assertGuest();
    }

    public function test_bloquea_despues_de_cinco_intentos(): void
    {
        User::factory()->create(['email' => 'ana@salon.test', 'password' => 'clave-segura']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/ingresar', ['email' => 'ana@salon.test', 'password' => 'mal']);
        }

        $this->post('/ingresar', ['email' => 'ana@salon.test', 'password' => 'clave-segura'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_recepcion_no_accede_a_lo_del_duenio(): void
    {
        $this->actingAs(User::factory()->create());
        $pago = Evento::factory()->create()->pagos()->create(['fecha' => today(), 'importe' => 1000, 'medio' => 'efectivo']);

        $this->get('/ingresos')->assertForbidden();
        $this->get('/configuracion')->assertForbidden();
        $this->get('/servicios/create')->assertForbidden();
        $this->delete("/pagos/{$pago->id}")->assertForbidden();
        $this->assertNotSoftDeleted($pago);

        $this->get('/agenda')->assertOk()->assertDontSee('Ingresos');
        $this->get('/servicios')->assertOk();
    }

    public static function paginas(): array
    {
        return array_map(fn (string $ruta) => [$ruta], [
            '/agenda', '/eventos', '/eventos?pasados=1&estado=confirmado&buscar=de', '/eventos/create', '/eventos/1', '/eventos/1/edit', '/eventos/1/mesas',
            '/clientes', '/clientes?buscar=ana', '/clientes/create', '/clientes/1', '/clientes/1/edit', '/servicios', '/servicios/create', '/servicios/1/edit',
            '/ingresos', '/ingresos?anio=2020', '/configuracion',
        ]);
    }

    #[DataProvider('paginas')]
    public function test_todas_las_pantallas_abren_con_los_datos_de_prueba(string $ruta): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->where('rol', 'duenio')->sole());

        $this->get($ruta)->assertOk();
    }

    public function test_los_datos_de_prueba_respetan_las_reglas(): void
    {
        $this->seed(DatabaseSeeder::class);
        $eventos = Evento::query()->confirmados()->with('renglones', 'pagos')->orderBy('inicio')->get();

        $this->assertGreaterThan(40, $eventos->count());
        foreach ($eventos as $i => $evento) {
            $this->assertGreaterThanOrEqual(0, $evento->saldo(), $evento->nombre);
            $this->assertGreaterThanOrEqual($evento->senia(), $evento->pagado(), $evento->nombre);
            $anterior = $eventos[$i - 1] ?? null;
            $this->assertTrue(! $anterior || $anterior->fin->addMinutes(120)->lessThanOrEqualTo($evento->inicio), $evento->nombre);
        }
    }

    public function test_el_duenio_agrega_y_quita_usuarios(): void
    {
        $duenio = User::factory()->duenio()->create();
        $this->actingAs($duenio);

        $this->post('/configuracion/usuarios', ['name' => 'Eva', 'email' => 'eva@salon.test', 'password' => 'corta', 'rol' => 'recepcion'])->assertSessionHasErrorsIn('usuario', 'password');
        $this->post('/configuracion/usuarios', ['name' => 'Eva', 'email' => 'eva@salon.test', 'password' => 'clave-larga', 'rol' => 'recepcion'])->assertSessionHasNoErrors();
        $this->delete('/configuracion/usuarios/'.User::query()->where('email', 'eva@salon.test')->value('id'));
        $this->delete("/configuracion/usuarios/{$duenio->id}")->assertSessionHasErrors('regla');

        $this->assertSame([$duenio->id], User::query()->pluck('id')->all());
    }

    public function test_crea_el_primer_duenio_desde_la_consola(): void
    {
        $this->artisan('salon:duenio', ['nombre' => 'Eva', 'email' => 'eva@salon.test'])
            ->expectsQuestion('Contraseña (ocho caracteres o más)', 'corta')
            ->assertFailed();

        $this->artisan('salon:duenio', ['nombre' => 'Eva', 'email' => 'eva@salon.test'])
            ->expectsQuestion('Contraseña (ocho caracteres o más)', 'clave-larga')
            ->assertSuccessful();

        $this->assertTrue(User::query()->sole()->esDuenio());
    }
}
