@php
    use App\Support\Pesos;

    // Tope del eje: el primer número redondo que deja entrar al mes más alto
    $maximo = max(1, $meses->max('cobrado'));
    $base = 10 ** floor(log10($maximo));
    $tope = collect([1, 2, 3, 4, 5, 6, 8, 10])->map(fn ($n) => (int) ($n * $base))->first(fn ($n) => $n >= $maximo);
    $corto = fn (int $n) => $n >= 1_000_000 ? '$'.rtrim(rtrim(number_format($n / 1_000_000, 1, ',', ''), '0'), ',').' M' : Pesos::mostrar($n);
    $vendidos = $meses->sum('vendidos');
    $sabados = $meses->sum('sabados');
    $mayor = max(1, $tipos->max('total') ?? 1);
@endphp
<x-layout titulo="Ingresos">
    <div class="titulo">
        <h1>Ingresos {{ $anio }}</h1>
        <div class="acciones">
            <a class="boton" href="{{ route('ingresos', ['anio' => $anio - 1]) }}">{{ $anio - 1 }}</a>
            <a class="boton" href="{{ route('ingresos', ['anio' => $anio + 1]) }}">{{ $anio + 1 }}</a>
        </div>
    </div>

    <dl class="cifras">
        <div><dt>Cobrado en el año</dt><dd>@pesos($meses->sum('cobrado'))</dd></div>
        <div><dt>Falta cobrar de lo confirmado</dt><dd>@pesos($deudores->sum(fn ($evento) => $evento->saldo()))</dd></div>
        <div><dt>Sábados vendidos</dt><dd>{{ $vendidos }} de {{ $sabados }}</dd></div>
    </dl>

    <div class="pila">
        <section class="hoja" aria-labelledby="t-cobrado">
            <h2 id="t-cobrado">Cobrado por mes</h2>
            <div class="grafico" style="margin-top:1.75rem">
                <div class="eje" aria-hidden="true">
                    @foreach ([0, 0.5, 1] as $parte)<span style="bottom:{{ $parte * 100 }}%">{{ $parte === 0 ? '$0' : $corto((int) ($tope * $parte)) }}</span>@endforeach
                </div>
                <div class="columnas-mes">
                    <span class="guia" style="bottom:50%"></span><span class="guia" style="bottom:100%"></span>
                    @foreach ($meses as $mes)
                        <button type="button" class="mes" aria-label="{{ ucfirst($mes->fecha->translatedFormat('F')) }}: {{ Pesos::mostrar($mes->cobrado) }}">
                            <i style="height:{{ round($mes->cobrado * 100 / $tope, 2) }}%"></i>
                            <span class="globo"><b>@pesos($mes->cobrado)</b>{{ ucfirst($mes->fecha->translatedFormat('F')) }}, {{ $mes->eventos }} {{ $mes->eventos === 1 ? 'evento' : 'eventos' }}</span>
                        </button>
                    @endforeach
                </div>
                <div class="pie-mes" aria-hidden="true">@foreach ($meses as $mes)<span><span class="solo-grande">{{ ucfirst($mes->fecha->translatedFormat('M')) }}</span><span class="solo-chico">{{ mb_strtoupper(mb_substr($mes->fecha->translatedFormat('M'), 0, 1)) }}</span></span>@endforeach</div>
            </div>
            <details style="margin-top:1rem">
                <summary>Ver los números</summary>
                <table class="tabla">
                    <thead><tr><th>Mes</th><th class="der">Cobrado</th><th class="der">Eventos</th><th class="der">Sábados vendidos</th></tr></thead>
                    <tbody>
                        @foreach ($meses as $mes)
                            <tr><td>{{ ucfirst($mes->fecha->translatedFormat('F')) }}</td><td class="der numero">@pesos($mes->cobrado)</td><td class="der numero">{{ $mes->eventos }}</td><td class="der numero">{{ $mes->vendidos }} de {{ $mes->sabados }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>

        <div class="columnas" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,24rem),1fr))">
            <section class="hoja" aria-labelledby="t-sabados">
                <h2 id="t-sabados">Sábados vendidos</h2>
                <p class="suave" style="margin-bottom:1rem">Cada círculo es un sábado del mes.</p>
                <ul class="noches">
                    @foreach ($meses as $mes)
                        <li aria-label="{{ ucfirst($mes->fecha->translatedFormat('F')) }}: {{ $mes->vendidos }} de {{ $mes->sabados }}">
                            <ol aria-hidden="true">@for ($i = 0; $i < $mes->sabados; $i++)<li @class(['vendida' => $i < $mes->vendidos])></li>@endfor</ol>
                            <span class="suave" aria-hidden="true"><span class="solo-grande">{{ ucfirst($mes->fecha->translatedFormat('M')) }}</span><span class="solo-chico">{{ mb_strtoupper(mb_substr($mes->fecha->translatedFormat('M'), 0, 1)) }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="hoja" aria-labelledby="t-tipos">
                <h2 id="t-tipos">Facturado por tipo de evento</h2>
                @if ($tipos->isEmpty())
                    <p class="suave">No hay eventos confirmados en {{ $anio }}.</p>
                @else
                    <dl class="barras">
                        @foreach ($tipos as $fila)
                            <dt>{{ $fila->tipo }}</dt>
                            <dd title="{{ $fila->cantidad }} {{ $fila->cantidad === 1 ? 'evento' : 'eventos' }}"><i style="width:calc({{ round($fila->total * 100 / $mayor, 1) }}% * .72)"></i><span class="numero">{{ $corto($fila->total) }}</span></dd>
                        @endforeach
                    </dl>
                @endif
            </section>
        </div>

        <section class="hoja" aria-labelledby="t-deudores">
            <h2 id="t-deudores">Saldos pendientes</h2>
            @if ($deudores->isEmpty())
                <p class="suave">No hay saldos pendientes.</p>
            @else
                <table class="tabla apilable">
                    <thead><tr><th>Evento</th><th>Fecha</th><th>Teléfono</th><th class="der">Total</th><th class="der">Falta cobrar</th></tr></thead>
                    <tbody>
                        @foreach ($deudores as $evento)
                            <tr>
                                <td><a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre }}</a><small>{{ $evento->cliente->nombre }}</small></td>
                                <td data-nombre="Fecha" class="numero">{{ $evento->inicio->translatedFormat('j M Y') }}@if ($evento->realizado())<small>Ya se hizo</small>@endif</td>
                                <td data-nombre="Teléfono" class="numero">{{ $evento->cliente->telefono }}</td>
                                <td data-nombre="Total" class="der numero">@pesos($evento->total())</td>
                                <td data-nombre="Falta cobrar" class="der numero"><b>@pesos($evento->saldo())</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
</x-layout>
