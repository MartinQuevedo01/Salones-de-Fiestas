<?php

namespace Tests\Feature;

use App\Enums\Asistencia;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MesasTest extends TestCase
{
    use RefreshDatabase;

    private Evento $evento;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->evento = Evento::factory()->create();
    }

    private function cargar(string $nombres)
    {
        return $this->post("/eventos/{$this->evento->id}/invitados", ['nombres' => $nombres, 'menu' => 'clasico']);
    }

    public function test_carga_una_lista_pegada_sin_repetidos_ni_renglones_vacios(): void
    {
        $this->cargar("Ana Ríos\r\n\r\n  Luis   Vera \nana ríos\n")->assertSessionHasNoErrors();
        $this->cargar("LUIS VERA\nMora Sosa");

        $this->assertSame(['Ana Ríos', 'Luis Vera', 'Mora Sosa'], $this->evento->listaInvitados()->pluck('nombre')->all());
    }

    public function test_agrega_mesas_sin_repetir_el_numero(): void
    {
        $this->post("/eventos/{$this->evento->id}/mesas", ['cantidad' => 3, 'lugares' => 10]);
        $this->delete('/mesas/'.$this->evento->mesas()->where('nombre', 'Mesa 2')->value('id'));
        $this->post("/eventos/{$this->evento->id}/mesas", ['cantidad' => 2, 'lugares' => 8])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['Mesa 1', 'Mesa 2', 'Mesa 3', 'Mesa 4'], $this->evento->mesas()->pluck('nombre')->all());
    }

    public function test_no_sienta_a_mas_personas_que_lugares(): void
    {
        $mesa = $this->evento->mesas()->create(['nombre' => 'Mesa 1', 'lugares' => 2]);
        $this->cargar("A\nB\nC");
        [$a, $b, $c] = $this->evento->listaInvitados()->get()->all();

        $this->patch("/invitados/{$a->id}", ['mesa_id' => $mesa->id])->assertSessionHasNoErrors();
        $this->patch("/invitados/{$b->id}", ['mesa_id' => $mesa->id])->assertSessionHasNoErrors();
        $this->patch("/invitados/{$c->id}", ['mesa_id' => $mesa->id])->assertSessionHasErrors('regla');

        $this->assertNull($c->fresh()->mesa_id);
    }

    public function test_no_sienta_a_nadie_en_la_mesa_de_otro_evento(): void
    {
        $ajena = Evento::factory()->create()->mesas()->create(['nombre' => 'Mesa 1', 'lugares' => 10]);
        $this->cargar('Ana');
        $ana = $this->evento->listaInvitados()->sole();

        $this->patch("/invitados/{$ana->id}", ['mesa_id' => $ajena->id])->assertSessionHasErrors('mesa_id');
        $this->assertNull($ana->fresh()->mesa_id);
    }

    public function test_quien_avisa_que_no_va_libera_su_lugar(): void
    {
        $mesa = $this->evento->mesas()->create(['nombre' => 'Mesa 1', 'lugares' => 2]);
        $this->cargar('Ana');
        $ana = $this->evento->listaInvitados()->sole();
        $this->patch("/invitados/{$ana->id}", ['mesa_id' => $mesa->id]);

        $this->patch("/invitados/{$ana->id}", ['asistencia' => 'no_asiste'])->assertSessionHasNoErrors();

        $this->assertSame(Asistencia::NoAsiste, $ana->fresh()->asistencia);
        $this->assertNull($ana->fresh()->mesa_id);
    }

    public function test_eliminar_una_mesa_no_elimina_a_sus_invitados(): void
    {
        $mesa = $this->evento->mesas()->create(['nombre' => 'Mesa 1', 'lugares' => 2]);
        $this->cargar('Ana');
        $ana = $this->evento->listaInvitados()->sole();
        $this->patch("/invitados/{$ana->id}", ['mesa_id' => $mesa->id]);

        $this->delete("/mesas/{$mesa->id}");

        $this->assertNull($ana->fresh()->mesa_id);
    }
}
