<?php

namespace App\Acciones;

use App\Enums\EstadoEvento;
use App\Exceptions\ReglaDelSalon;
use App\Models\Evento;
use App\Models\Salon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Cuida que no haya dos eventos confirmados en la misma fecha. */
class Agenda
{
    /**
     * Eventos confirmados que se pisan con ese horario, contando el tiempo
     * de limpieza y armado que el salón necesita entre uno y otro.
     *
     * @return Collection<int, Evento>
     */
    public function superpuestos(CarbonInterface $inicio, CarbonInterface $fin, ?Evento $ignorar = null): Collection
    {
        $margen = Salon::actual()->minutos_entre_eventos;

        return Evento::query()
            ->confirmados()
            ->when($ignorar?->exists, fn ($consulta) => $consulta->whereKeyNot($ignorar->getKey()))
            ->where('inicio', '<', $fin->copy()->addMinutes($margen))
            ->where('fin', '>', $inicio->copy()->subMinutes($margen))
            ->orderBy('inicio')
            ->get();
    }

    public function asegurarLibre(CarbonInterface $inicio, CarbonInterface $fin, ?Evento $ignorar = null): void
    {
        $otro = $this->superpuestos($inicio, $fin, $ignorar)->first();

        if ($otro) {
            throw new ReglaDelSalon(sprintf(
                'La fecha está ocupada: %s es el %s de %s a %s, y el salón necesita %d minutos entre eventos.',
                $otro->nombre,
                $otro->inicio->translatedFormat('j \d\e F'),
                $otro->inicio->format('H:i'),
                $otro->fin->format('H:i'),
                Salon::actual()->minutos_entre_eventos,
            ));
        }
    }

    public function confirmar(Evento $evento): void
    {
        $this->enTurno(function () use ($evento) {
            $this->asegurarLibre($evento->inicio, $evento->fin, $evento);
            $evento->estado = EstadoEvento::Confirmado;
            $evento->save();
        });
    }

    /**
     * Ejecuta de a uno los cambios que ocupan fechas. Bloquear la fila del salón evita
     * que dos personas confirmen la misma noche al mismo tiempo.
     */
    public function enTurno(callable $cambio): mixed
    {
        return DB::transaction(function () use ($cambio) {
            Salon::query()->whereKey(Salon::actual()->getKey())->lockForUpdate()->first();

            return $cambio();
        });
    }
}
