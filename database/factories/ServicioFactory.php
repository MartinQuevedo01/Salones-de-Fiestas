<?php

namespace Database\Factories;

use App\Enums\Modalidad;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Servicio> */
class ServicioFactory extends Factory
{
    protected $model = Servicio::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(2, true),
            'modalidad' => Modalidad::Fijo,
            'precio' => 100_000,
            'activo' => true,
        ];
    }

    public function porPersona(int $precio = 10_000): static
    {
        return $this->state(['modalidad' => Modalidad::PorPersona, 'precio' => $precio]);
    }
}
