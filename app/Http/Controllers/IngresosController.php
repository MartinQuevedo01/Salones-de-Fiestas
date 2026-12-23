<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Pago;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class IngresosController extends Controller
{
    public function __invoke(Request $request): View
    {
        $anio = $request->integer('anio');
        $anio = $anio >= 2000 && $anio <= 2100 ? $anio : (int) now()->year;
        $desde = CarbonImmutable::create($anio)->startOfYear();
        $hasta = $desde->endOfYear();

        $cobrado = Pago::query()
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get(['fecha', 'importe'])
            ->groupBy(fn (Pago $pago) => $pago->fecha->month)
            ->map(fn (Collection $pagos) => (int) $pagos->sum('importe'));

        $eventos = Evento::query()
            ->confirmados()
            ->with('renglones')
            ->whereBetween('inicio', [$desde, $hasta])
            ->get();

        $noches = $eventos
            ->filter(fn (Evento $evento) => $evento->inicio->isSaturday())
            ->groupBy(fn (Evento $evento) => $evento->inicio->toDateString())
            ->keys()
            ->countBy(fn (string $fecha) => CarbonImmutable::parse($fecha)->month);

        $meses = collect(range(1, 12))->map(fn (int $mes) => (object) [
            'fecha' => $desde->month($mes),
            'cobrado' => $cobrado->get($mes, 0),
            'eventos' => $eventos->filter(fn (Evento $evento) => $evento->inicio->month === $mes)->count(),
            'sabados' => $this->sabados($desde->month($mes)),
            'vendidos' => $noches->get($mes, 0),
        ]);

        return view('ingresos', [
            'anio' => $anio,
            'meses' => $meses,
            'tipos' => $eventos
                ->groupBy(fn (Evento $evento) => $evento->tipo->value)
                ->map(fn (Collection $grupo) => (object) [
                    'tipo' => $grupo->first()->tipo->etiqueta(),
                    'cantidad' => $grupo->count(),
                    'total' => $grupo->sum(fn (Evento $evento) => $evento->total()),
                ])
                ->sortByDesc('total')
                ->values(),
            'deudores' => Evento::query()
                ->confirmados()
                ->with('cliente', 'renglones', 'pagos')
                ->orderBy('inicio')
                ->get()
                ->filter(fn (Evento $evento) => $evento->saldo() > 0)
                ->values(),
        ]);
    }

    private function sabados(CarbonImmutable $mes): int
    {
        return collect($mes->startOfMonth()->toPeriod($mes->endOfMonth()))->filter->isSaturday()->count();
    }
}
