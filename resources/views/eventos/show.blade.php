@php
    $pasos = ['consulta' => 'Consulta', 'presupuestado' => 'Presupuestado', 'confirmado' => 'Confirmado', 'realizado' => 'Realizado'];
    $orden = array_keys($pasos);
    $actual = array_search($evento->claveEstado(), $orden, true);
    $abierto = ! $evento->cancelado();
    $total = $evento->total();
    $pagado = $evento->pagado();
    $saldo = $evento->saldo();
    $senia = $evento->senia();
@endphp
<x-layout :titulo="$evento->nombre">
    <div class="titulo">
        <div>
            <h1>{{ $evento->nombre }}</h1>
            @if ($abierto)
                <ol class="recorrido" aria-label="Estado del evento">
                    @foreach ($orden as $i => $clave)
                        <li @class(['hecho' => $i <= $actual, 'actual' => $i === $actual]) @if ($i === $actual) aria-current="step" @endif>{{ $pasos[$clave] }}</li>
                    @endforeach
                </ol>
            @else
                <p style="margin-top:.75rem"><x-estado :evento="$evento" /></p>
            @endif
        </div>
        <div class="acciones">
            @if ($abierto)
                <a class="boton" href="{{ route('eventos.edit', $evento) }}">Editar</a>
                @if ($total > 0)<a class="boton principal" href="{{ route('eventos.pdf', $evento) }}">Descargar presupuesto</a>@endif
            @else
                <form method="post" action="{{ route('eventos.reabrir', $evento) }}">@csrf <button class="boton principal">Reabrir evento</button></form>
            @endif
        </div>
    </div>

    @if ($superpuestos->isNotEmpty())
        <p class="mensaje atencion">Esa fecha ya está vendida: <a href="{{ route('eventos.show', $superpuestos->first()) }}">{{ $superpuestos->first()->nombre }}</a>, de {{ $superpuestos->first()->inicio->format('H:i') }} a {{ $superpuestos->first()->fin->format('H:i') }}. Para confirmar este evento hay que cambiarle el día o la hora.</p>
    @endif

    <dl class="datos">
        <div><dt>Fecha</dt><dd>{{ ucfirst($evento->inicio->translatedFormat('l j \d\e F \d\e Y')) }}</dd></div>
        <div><dt>Horario</dt><dd class="numero">{{ $evento->inicio->format('H:i') }} a {{ $evento->fin->format('H:i') }}</dd></div>
        <div><dt>Tipo</dt><dd>{{ $evento->tipo->etiqueta() }}</dd></div>
        <div><dt>Invitados</dt><dd class="numero">{{ $evento->invitados }}</dd></div>
        <div><dt>Cliente</dt><dd><a href="{{ route('clientes.show', $evento->cliente) }}">{{ $evento->cliente->nombre }}</a></dd></div>
        @if ($evento->cliente->telefono)<div><dt>Teléfono</dt><dd class="numero">{{ $evento->cliente->telefono }}</dd></div>@endif
    </dl>

    @if ($evento->notas)<p class="notas">{{ $evento->notas }}</p>@endif

    <div class="columnas">
        <div class="pila">
            <section class="hoja" aria-labelledby="t-presupuesto">
                <h2 id="t-presupuesto">Presupuesto</h2>
                <table class="tabla apilable">
                    <thead><tr><th>Servicio</th><th class="der">Precio</th><th class="der">Cantidad</th><th class="der">Importe</th>@if ($abierto)<th><span class="oculto">Acciones</span></th>@endif</tr></thead>
                    <tbody>
                        <tr>
                            <td>Alquiler del salón</td><td class="solo-grande"></td><td class="solo-grande"></td>
                            <td data-nombre="Importe" class="der numero">@pesos($evento->alquiler)</td>
                            @if ($abierto)<td></td>@endif
                        </tr>
                        @foreach ($evento->renglones as $renglon)
                            <tr>
                                <td>{{ $renglon->nombre }}<small class="solo-chico">{{ $renglon->unidades($evento->invitados) }} x @pesos($renglon->precio)</small></td>
                                <td class="der numero solo-grande">@pesos($renglon->precio)</td>
                                <td class="der numero solo-grande">{{ $renglon->unidades($evento->invitados) }}</td>
                                <td data-nombre="Importe" class="der numero">@pesos($renglon->importe($evento->invitados))</td>
                                @if ($abierto)
                                    <td class="der">
                                        <form method="post" action="{{ route('renglones.destroy', $renglon) }}">@csrf @method('delete')
                                            <button class="enlace peligro" style="padding-block:0" aria-label="Quitar {{ $renglon->nombre }}">Quitar</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @if ($evento->descuento)
                            <tr><th colspan="3" scope="row">Descuento</th><td class="der numero">-@pesos($evento->descuento)</td>@if ($abierto)<td></td>@endif</tr>
                        @endif
                        <tr class="total"><th colspan="3" scope="row">Total</th><td class="der numero">@pesos($total)</td>@if ($abierto)<td></td>@endif</tr>
                    </tfoot>
                </table>

                @if ($abierto)
                    <form class="en-linea" style="margin-top:1.25rem" method="post" action="{{ route('renglones.store', $evento) }}">
                        @csrf
                        <x-campo nombre="servicio_id" etiqueta="Sumar un servicio" bolsa="renglon">
                            <select id="servicio_id" name="servicio_id">
                                @foreach ($servicios as $servicio)
                                    <option value="{{ $servicio->id }}">{{ $servicio->nombre }}, @pesos($servicio->precio){{ $servicio->modalidad === \App\Enums\Modalidad::PorPersona ? ' por invitado' : '' }}</option>
                                @endforeach
                            </select>
                        </x-campo>
                        <button class="boton">Sumar</button>
                    </form>
                @endif
            </section>

            <section class="hoja" aria-labelledby="t-invitados">
                <div class="titulo" style="margin-bottom:.5rem">
                    <h2 id="t-invitados">Invitados y mesas</h2>
                    <a class="boton" href="{{ route('mesas.index', $evento) }}">{{ $evento->listaInvitados->isEmpty() ? 'Cargar la lista' : 'Armar las mesas' }}</a>
                </div>
                @if ($evento->listaInvitados->isEmpty())
                    <p class="suave">Todavía no hay invitados cargados.</p>
                @else
                    @php($cuenta = $evento->listaInvitados->countBy(fn ($i) => $i->asistencia->value))
                    <p><b class="numero">{{ $cuenta->get('confirmado', 0) }}</b> van, <b class="numero">{{ $cuenta->get('pendiente', 0) }}</b> sin responder y <b class="numero">{{ $cuenta->get('no_asiste', 0) }}</b> no van. Hay <b class="numero">{{ $evento->mesas->count() }}</b> {{ $evento->mesas->count() === 1 ? 'mesa' : 'mesas' }}.</p>
                @endif
            </section>
        </div>

        <section class="hoja" aria-labelledby="t-cuenta">
            <h2 id="t-cuenta">Cuenta</h2>
            <p class="suave">{{ $saldo > 0 ? 'Falta cobrar' : 'Saldo' }}</p>
            <p class="saldo">@pesos($saldo)</p>
            @if ($total > 0)
                <div class="avance" role="img" aria-label="Cobrado {{ intdiv($pagado * 100, $total) }} por ciento del total">
                    <span style="width:{{ min(100, $pagado * 100 / $total) }}%"></span>
                    @unless ($evento->confirmado())<i style="left:{{ $senia * 100 / $total }}%"></i>@endunless
                </div>
                <p class="suave">Cobrado @pesos($pagado) de @pesos($total).
                    @if ($abierto && ! $evento->confirmado()) La fecha se confirma al llegar a la seña de @pesos($senia). @endif
                </p>
            @endif

            @if ($evento->pagos->isNotEmpty())
                <table class="tabla" style="margin-top:1rem">
                    <thead><tr><th>Pago</th><th class="der">Importe</th></tr></thead>
                    <tbody>
                        @foreach ($evento->pagos as $pago)
                            <tr>
                                <td>{{ $pago->fecha->translatedFormat('j M Y') }}<small>{{ $pago->medio->etiqueta() }}{{ $pago->detalle ? ', '.mb_strtolower($pago->detalle) : '' }}</small></td>
                                <td class="der numero">@pesos($pago->importe)
                                    @can('administrar')
                                        <form method="post" action="{{ route('pagos.destroy', $pago) }}" data-confirmar="¿Anular el pago de @pesos($pago->importe) del {{ $pago->fecha->translatedFormat('j \d\e F') }}?" data-accion="Anular pago">@csrf @method('delete')
                                            <button class="enlace peligro" style="padding:0;font-size:.9375rem">Anular</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if ($abierto && $saldo > 0)
                <details style="margin-top:1.25rem" @if ($errors->pago->any() || $evento->pagos->isEmpty()) open @endif>
                    <summary>Registrar un pago</summary>
                    <form class="formulario" method="post" action="{{ route('pagos.store', $evento) }}">
                        @csrf
                        <x-campo nombre="importe" etiqueta="Importe" bolsa="pago" :valor="\App\Support\Pesos::numero($evento->confirmado() ? $saldo : max(1, $senia - $pagado))" inputmode="numeric" data-pesos required />
                        <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" bolsa="pago" :valor="today()->toDateString()" :max="today()->toDateString()" required />
                        <x-campo nombre="medio" etiqueta="Medio de pago" bolsa="pago">
                            <select id="medio" name="medio">
                                @foreach (\App\Enums\MedioPago::cases() as $medio)
                                    <option value="{{ $medio->value }}" @selected(old('medio') === $medio->value)>{{ $medio->etiqueta() }}</option>
                                @endforeach
                            </select>
                        </x-campo>
                        <x-campo nombre="detalle" etiqueta="Detalle (opcional)" bolsa="pago" maxlength="120" />
                        <button class="boton principal">Registrar pago</button>
                    </form>
                </details>
            @endif
        </section>
    </div>

    @if ($abierto && ! $evento->realizado())
        <div class="acciones" style="margin-top:2rem">
            @if ($evento->estado === \App\Enums\EstadoEvento::Consulta)
                <form method="post" action="{{ route('eventos.presupuestar', $evento) }}">@csrf <button class="boton">Marcar como presupuestado</button></form>
            @endif
            <form method="post" action="{{ route('eventos.cancelar', $evento) }}" data-accion="Cancelar evento"
                data-confirmar="¿Cancelar {{ $evento->nombre }}?{{ $pagado > 0 ? ' Los pagos registrados se conservan.' : '' }} La fecha queda libre.">@csrf
                <button class="boton peligro">Cancelar evento</button>
            </form>
        </div>
    @endif
</x-layout>
