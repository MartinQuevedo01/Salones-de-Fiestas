<?php

namespace Database\Factories;

use App\Enums\EstadoEvento;
use App\Enums\TipoEvento;
use App\Models\Cliente;
use App\Models\Evento;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Evento> */
class EventoFactory extends Factory
{
    protected $model = Evento::class;

    public function definition(): array
    {
        $inicio = CarbonImmutable::today()->addDays(60)->setTime(21, 0);

        return [
            'cliente_id' => Cliente::factory(),
            'nombre' => 'Fiesta de '.fake()->firstName(),
            'tipo' => TipoEvento::Cumpleanios,
            'estado' => EstadoEvento::Consulta,
            'inicio' => $inicio,
            'fin' => $inicio->addHours(7),
            'invitados' => 100,
            'alquiler' => 1_000_000,
        ];
    }

    public function el(string $inicio, string $fin): static
    {
        return $this->state(['inicio' => CarbonImmutable::parse($inicio), 'fin' => CarbonImmutable::parse($fin)]);
    }

    public function confirmado(): static
    {
        return $this->state(['estado' => EstadoEvento::Confirmado]);
    }

    public function cancelado(): static
    {
        return $this->state(['estado' => EstadoEvento::Cancelado]);
    }
}
