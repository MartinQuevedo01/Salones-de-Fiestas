<?php

namespace Tests\Feature;

use App\Enums\EstadoEvento;
use App\Models\Cliente;
use App\Models\Evento;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 12:00');
        Salon::query()->create(['nombre' => 'Salón', 'capacidad' => 150, 'minutos_entre_eventos' => 120, 'porcentaje_senia' => 30]);
        $this->actingAs(User::factory()->create());
    }

    private function formulario(array $cambios = []): array
    {
        return [
            'cliente_nombre' => 'Ana Ríos', 'nombre' => 'Quince de Sol', 'tipo' => 'quince', 'fecha' => '2027-03-06',
            'desde' => '21:00', 'hasta' => '05:00', 'invitados' => '100', 'alquiler' => '1.900.000', ...$cambios,
        ];
    }

    public function test_crea_un_evento_con_cliente_nuevo_que_termina_al_dia_siguiente(): void
    {
        $this->post('/eventos', $this->formulario())->assertSessionHasNoErrors();

        $evento = Evento::query()->sole();
        $this->assertSame('Ana Ríos', $evento->cliente->nombre);
        $this->assertSame('2027-03-07 05:00', $evento->fin->format('Y-m-d H:i'));
        $this->assertSame(1_900_000, $evento->alquiler);
        $this->assertSame(EstadoEvento::Consulta, $evento->estado);
    }

    public function test_usa_un_cliente_existente(): void
    {
        $cliente = Cliente::factory()->create();

        $this->post('/eventos', $this->formulario(['cliente_nombre' => null, 'cliente_id' => $cliente->id]))->assertSessionHasNoErrors();

        $this->assertSame(1, Cliente::query()->count());
        $this->assertTrue($cliente->eventos()->exists());
    }

    public function test_no_acepta_mas_invitados_que_la_capacidad(): void
    {
        $this->post('/eventos', $this->formulario(['invitados' => '151']))->assertSessionHasErrors('invitados');
        $this->assertSame(0, Evento::query()->count());
    }

    public static function horarios(): array
    {
        // Hay un evento confirmado de 21:00 a 05:00 y hacen falta 120 minutos entre uno y otro
        return [
            'misma noche' => ['2027-03-06', '22:00', '04:00', false],
            'termina con menos de dos horas de margen' => ['2027-03-06', '14:00', '19:30', false],
            'termina justo dos horas antes' => ['2027-03-06', '14:00', '19:00', true],
            'empieza la mañana siguiente, sin margen' => ['2027-03-07', '06:00', '12:00', false],
            'domingo a la tarde' => ['2027-03-07', '15:00', '19:00', true],
        ];
    }

    #[DataProvider('horarios')]
    public function test_no_se_puede_ocupar_una_fecha_vendida(string $fecha, string $desde, string $hasta, bool $libre): void
    {
        Evento::factory()->confirmado()->el('2027-03-06 21:00', '2027-03-07 05:00')->create();

        $respuesta = $this->post('/eventos', $this->formulario(compact('fecha', 'desde', 'hasta')));

        $libre ? $respuesta->assertSessionHasNoErrors() : $respuesta->assertSessionHasErrors('regla');
        $this->assertSame($libre ? 2 : 1, Evento::query()->count());
    }

    public function test_dos_consultas_pueden_compartir_la_fecha(): void
    {
        Evento::factory()->el('2027-03-06 21:00', '2027-03-07 05:00')->create();

        $this->post('/eventos', $this->formulario())->assertSessionHasNoErrors();
        $this->assertSame(2, Evento::query()->count());
    }

    public function test_un_evento_confirmado_no_se_puede_mover_a_una_fecha_vendida(): void
    {
        Evento::factory()->confirmado()->el('2027-03-06 21:00', '2027-03-07 05:00')->create();
        $evento = Evento::factory()->confirmado()->el('2027-03-13 21:00', '2027-03-14 05:00')->create();

        $this->put("/eventos/{$evento->id}", $this->formulario(['cliente_id' => $evento->cliente_id, 'fecha' => '2027-03-06']))->assertSessionHasErrors('regla');
        $this->assertSame('2027-03-13', $evento->refresh()->inicio->toDateString());

        // Cambiar otros datos, sin moverlo, no choca consigo mismo
        $this->put("/eventos/{$evento->id}", $this->formulario(['cliente_id' => $evento->cliente_id, 'fecha' => '2027-03-13', 'nombre' => 'Otro nombre']))->assertSessionHasNoErrors();
        $this->assertSame('Otro nombre', $evento->refresh()->nombre);
    }

    public function test_cancelar_libera_la_fecha(): void
    {
        $evento = Evento::factory()->confirmado()->el('2027-03-06 21:00', '2027-03-07 05:00')->create();

        $this->post("/eventos/{$evento->id}/cancelar")->assertSessionHasNoErrors();
        $this->post('/eventos', $this->formulario())->assertSessionHasNoErrors();
    }

    public function test_no_se_cancela_un_evento_que_ya_se_hizo(): void
    {
        $evento = Evento::factory()->confirmado()->el('2027-01-02 21:00', '2027-01-03 05:00')->create();

        $this->post("/eventos/{$evento->id}/cancelar")->assertSessionHasErrors('regla');
        $this->assertTrue($evento->refresh()->realizado());
    }

    public function test_la_agenda_muestra_el_mes_pedido(): void
    {
        Evento::factory()->confirmado()->el('2027-03-06 21:00', '2027-03-07 05:00')->create(['nombre' => 'Quince de Luz']);

        $this->get('/agenda?mes=2027-03')->assertOk()->assertSee('Marzo 2027')->assertSee('Quince de Luz');
        $this->get('/agenda?mes=cualquiera')->assertOk()->assertSee('Enero 2027');
    }
}
