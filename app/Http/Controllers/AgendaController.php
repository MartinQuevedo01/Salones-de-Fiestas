<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AgendaController extends Controller
{
    private const SABADOS = 12;

    public function __invoke(Request $request): View
    {
        $mes = $this->mes($request->query('mes'));
        $desde = $mes->startOfWeek(CarbonImmutable::MONDAY);
        $hasta = $mes->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $eventos = Evento::query()
            ->vigentes()
            ->whereBetween('inicio', [$desde, $hasta])
            ->orderBy('inicio')
            ->get()
            ->groupBy(fn (Evento $evento) => $evento->inicio->toDateString());

        return view('agenda', [
            'mes' => $mes,
            'semanas' => collect($desde->toPeriod($hasta))->map(fn ($dia) => CarbonImmutable::instance($dia))->chunk(7),
            'eventos' => $eventos,
            'sabados' => $this->proximosSabados(),
        ]);
    }

    private function mes(mixed $texto): CarbonImmutable
    {
        return is_string($texto) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $texto)
            ? CarbonImmutable::createFromFormat('!Y-m', $texto)
            : CarbonImmutable::now()->startOfMonth();
    }

    /** Los próximos sábados, con el evento que ocupa la noche o las reservas que están en danza. */
    private function proximosSabados(): Collection
    {
        $primero = CarbonImmutable::today();
        $primero = $primero->isSaturday() ? $primero : $primero->next(CarbonImmutable::SATURDAY);

        $eventos = Evento::query()
            ->vigentes()
            ->whereBetween('inicio', [$primero, $primero->addWeeks(self::SABADOS)])
            ->get()
            ->groupBy(fn (Evento $evento) => $evento->inicio->toDateString());

        return collect(range(0, self::SABADOS - 1))->map(function (int $semana) use ($primero, $eventos) {
            $fecha = $primero->addWeeks($semana);
            $delDia = $eventos->get($fecha->toDateString(), collect());

            return (object) [
                'fecha' => $fecha,
                'confirmado' => $delDia->first(fn (Evento $evento) => $evento->confirmado()),
                'pendientes' => $delDia->reject(fn (Evento $evento) => $evento->confirmado())->count(),
            ];
        });
    }
}
