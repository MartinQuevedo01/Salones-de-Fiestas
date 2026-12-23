<?php

namespace Tests\Feature;

use App\Enums\EstadoEvento;
use App\Models\Evento;
use App\Models\Pago;
use App\Models\Salon;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CuentaTest extends TestCase
{
    use RefreshDatabase;

    private Evento $evento;

    protected function setUp(): void
    {
        parent::setUp();
        Salon::query()->create(['nombre' => 'Salón', 'capacidad' => 200, 'porcentaje_senia' => 30]);
        $this->actingAs(User::factory()->duenio()->create());

        // 1.000.000 de alquiler + 100 invitados x 10.000 = 2.000.000. La seña es de 600.000
        $this->evento = Evento::factory()->create(['alquiler' => 1_000_000, 'invitados' => 100]);
        $this->sumar(Servicio::factory()->porPersona(10_000)->create());
    }

    private function sumar(Servicio $servicio, ?int $cantidad = null)
    {
        return $this->post("/eventos/{$this->evento->id}/renglones", ['servicio_id' => $servicio->id, 'cantidad' => $cantidad]);
    }

    private function pagar(string $importe, array $cambios = [])
    {
        return $this->post("/eventos/{$this->evento->id}/pagos", ['importe' => $importe, 'fecha' => today()->toDateString(), 'medio' => 'efectivo', ...$cambios]);
    }

    public function test_calcula_el_total_con_servicios_fijos_y_por_invitado(): void
    {
        $this->sumar(Servicio::factory()->create(['precio' => 250_000]), 2);

        $evento = $this->evento->fresh();
        $this->assertSame(2_500_000, $evento->total());

        $evento->update(['invitados' => 120, 'descuento' => 200_000]);
        $this->assertSame(2_500_000, $evento->fresh()->total()); // 1.000.000 + 1.200.000 + 500.000 - 200.000
    }

    public function test_cambiar_la_lista_de_precios_no_toca_los_presupuestos_hechos(): void
    {
        Servicio::query()->first()->update(['precio' => 99_000]);

        $this->assertSame(2_000_000, $this->evento->fresh()->total());
    }

    public function test_la_fecha_se_confirma_recien_al_cubrir_la_senia(): void
    {
        $this->pagar('599.999')->assertSessionHasNoErrors();
        $this->assertSame(EstadoEvento::Consulta, $this->evento->fresh()->estado);

        $this->pagar('1')->assertSessionHasNoErrors();
        $this->assertSame(EstadoEvento::Confirmado, $this->evento->fresh()->estado);
        $this->assertSame(1_400_000, $this->evento->fresh()->saldo());
    }

    public function test_si_la_fecha_ya_se_vendio_no_se_registra_el_pago(): void
    {
        Evento::factory()->confirmado()->create(); // La fábrica usa el mismo día y hora

        $this->pagar('600.000')->assertSessionHasErrors('regla');

        $this->assertSame(0, Pago::query()->count());
        $this->assertSame(EstadoEvento::Consulta, $this->evento->fresh()->estado);
    }

    public function test_no_se_puede_cobrar_de_mas(): void
    {
        $this->pagar('2.000.001')->assertSessionHasErrors('regla');
        $this->pagar('2.000.000')->assertSessionHasNoErrors();
        $this->pagar('1')->assertSessionHasErrors('regla');
        $this->assertSame(0, $this->evento->fresh()->saldo());
    }

    public function test_valida_el_importe_y_la_fecha_del_pago(): void
    {
        $this->pagar('0')->assertSessionHasErrorsIn('pago', 'importe');
        $this->pagar('1500,50')->assertSessionHasErrorsIn('pago', 'importe');
        $this->pagar('1000', ['fecha' => today()->addDay()->toDateString()])->assertSessionHasErrorsIn('pago', 'fecha');
        $this->assertSame(0, Pago::query()->count());
    }

    public function test_el_total_no_puede_quedar_por_debajo_de_lo_cobrado(): void
    {
        $this->pagar('1.500.000');
        $renglon = $this->evento->renglones()->first();

        $this->delete("/renglones/{$renglon->id}")->assertSessionHasErrors('regla');
        $this->assertModelExists($renglon);
    }

    public function test_un_pago_anulado_deja_de_contar_pero_queda_registrado(): void
    {
        $this->pagar('600.000');
        $pago = Pago::query()->sole();

        $this->delete("/pagos/{$pago->id}")->assertSessionHasNoErrors();

        $this->assertSame(2_000_000, $this->evento->fresh()->saldo());
        $this->assertSoftDeleted($pago);
    }

    public function test_un_evento_cancelado_no_acepta_cambios_hasta_reabrirlo(): void
    {
        $this->pagar('600.000');
        $this->post("/eventos/{$this->evento->id}/cancelar");
        $this->pagar('1.000')->assertSessionHasErrors('regla');

        $this->post("/eventos/{$this->evento->id}/reabrir")->assertSessionHasNoErrors();
        $this->assertSame(EstadoEvento::Confirmado, $this->evento->fresh()->estado);
    }

    public function test_no_se_reabre_si_mientras_tanto_se_vendio_la_fecha(): void
    {
        $this->pagar('600.000');
        $this->post("/eventos/{$this->evento->id}/cancelar");
        Evento::factory()->confirmado()->create();

        $this->post("/eventos/{$this->evento->id}/reabrir")->assertSessionHasErrors('regla');
        $this->assertTrue($this->evento->fresh()->cancelado());
    }

    public function test_descarga_el_presupuesto_en_pdf(): void
    {
        $respuesta = $this->get("/eventos/{$this->evento->id}/presupuesto.pdf")->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $respuesta->getContent());
    }
}
