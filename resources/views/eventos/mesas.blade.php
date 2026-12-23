@php
    use App\Enums\Asistencia;
    use App\Enums\Menu;

    $abierto = ! $evento->cancelado();
    $confirmados = $van->filter(fn ($i) => $i->asistencia === Asistencia::Confirmado)->count();
    $mesas = $evento->mesas->keyBy('id');
@endphp
<x-layout :titulo="'Mesas de '.$evento->nombre">
    <div class="titulo">
        <div>
            <h1>Invitados y mesas</h1>
            <p><a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre }}</a>, {{ $evento->inicio->translatedFormat('l j \d\e F') }}</p>
        </div>
    </div>

    @if ($van->count() > $evento->invitados)
        <p class="mensaje atencion">Hay {{ $van->count() }} personas en la lista y el evento está presupuestado para {{ $evento->invitados }}. <a href="{{ route('eventos.edit', $evento) }}">Actualizá la cantidad</a> para que el total sea correcto.</p>
    @endif

    @if ($evento->listaInvitados->isNotEmpty())
        <p class="cuentas">
            <span><b>{{ $confirmados }}</b> confirmados</span>
            <span><b>{{ $van->count() - $confirmados }}</b> sin responder</span>
            <span><b>{{ $evento->mesas->sum('lugares') }}</b> lugares en {{ $evento->mesas->count() }} mesas</span>
            @foreach ($menus as $fila)
                @if ($fila->menu !== Menu::Clasico)<span><b>{{ $fila->cantidad }}</b> menú {{ lcfirst($fila->menu->etiqueta()) }}</span>@endif
            @endforeach
        </p>
    @endif

    <div class="salon" id="salon">
        <section aria-label="Mesas">
            @if ($evento->mesas->isEmpty())
                <p class="vacio">Todavía no hay mesas. Agregalas acá abajo y después ubicá a los invitados.</p>
            @endif
            <div class="pista">
                @foreach ($evento->mesas as $mesa)
                    <div class="mesa" data-mesa="{{ $mesa->id }}" data-libre="{{ $mesa->invitados->count() < $mesa->lugares ? 1 : 0 }}">
                        <svg viewBox="0 0 200 180" role="img" aria-label="{{ $mesa->nombre }}: {{ $mesa->invitados->count() }} de {{ $mesa->lugares }} lugares ocupados">
                            @for ($i = 0; $i < $mesa->lugares; $i++)
                                @php
                                    $angulo = 2 * M_PI * $i / $mesa->lugares - M_PI / 2;
                                    $persona = $mesa->invitados->values()->get($i);
                                @endphp
                                <circle @class(['silla', 'ocupada' => $persona?->asistencia === Asistencia::Confirmado, 'pendiente' => $persona?->asistencia === Asistencia::Pendiente])
                                    cx="{{ round(100 + 76 * cos($angulo), 1) }}" cy="{{ round(90 + 76 * sin($angulo), 1) }}" r="10">@if ($persona)<title>{{ $persona->nombre }}</title>@endif</circle>
                            @endfor
                            <circle class="mantel" cx="100" cy="90" r="57"/>
                            <text class="mesa-nombre" x="100" y="88" text-anchor="middle">{{ $mesa->nombre }}</text>
                            <text class="mesa-cuenta" x="100" y="107" text-anchor="middle">{{ $mesa->invitados->count() }} de {{ $mesa->lugares }}</text>
                        </svg>
                        @if ($abierto && $mesa->invitados->count() < $mesa->lugares)
                            <button type="button" class="boton elegir-mesa" data-sentar="{{ $mesa->id }}">Sentar acá</button>
                        @endif
                        <details>
                            <summary>Ver quiénes están</summary>
                            <ul>
                                @forelse ($mesa->invitados as $invitado)
                                    <li><button type="button" class="persona" aria-pressed="false" @if ($abierto) draggable="true" @endif data-invitado="{{ $invitado->id }}">{{ $invitado->nombre }}@if ($invitado->menu !== Menu::Clasico)<small>{{ $invitado->menu->etiqueta() }}</small>@endif</button></li>
                                @empty
                                    <li class="suave">Nadie por ahora.</li>
                                @endforelse
                            </ul>
                            @if ($abierto)
                                <form method="post" action="{{ route('mesas.destroy', $mesa) }}" data-mantener @if ($mesa->invitados->isNotEmpty()) data-confirmar="¿Eliminar {{ $mesa->nombre }}? Sus {{ $mesa->invitados->count() }} invitados quedan sin mesa." data-accion="Eliminar mesa" @endif>@csrf @method('delete')
                                    <button class="enlace peligro">Eliminar mesa</button>
                                </form>
                            @endif
                        </details>
                    </div>
                @endforeach
            </div>

            @if ($abierto)
                <form class="en-linea hoja" style="margin-top:1.5rem" method="post" action="{{ route('mesas.store', $evento) }}">
                    @csrf
                    <x-campo nombre="cantidad" etiqueta="Agregar mesas" tipo="number" bolsa="mesas" valor="1" min="1" max="60" required />
                    <x-campo nombre="lugares" etiqueta="Lugares en cada una" tipo="number" bolsa="mesas" valor="10" min="2" max="14" required />
                    <button class="boton">Agregar</button>
                </form>
            @endif
        </section>

        <aside class="hoja sin-mesa" data-mesa="" aria-labelledby="t-sin">
            <h2 id="t-sin">Sin mesa ({{ $sinMesa->count() }})</h2>
            @if ($sinMesa->isEmpty())
                <p class="suave">{{ $evento->listaInvitados->isEmpty() ? 'Cargá la lista de invitados para empezar.' : 'Todos tienen su lugar.' }}</p>
            @else
                <p class="suave">Arrastrá a cada persona hasta su mesa, o tocá el nombre y después la mesa.</p>
                <ul>
                    @foreach ($sinMesa as $invitado)
                        <li><button type="button" class="persona" aria-pressed="false" @if ($abierto) draggable="true" @endif data-invitado="{{ $invitado->id }}">{{ $invitado->nombre }}<small>{{ $invitado->asistencia === Asistencia::Pendiente ? 'Sin responder' : ($invitado->menu !== Menu::Clasico ? $invitado->menu->etiqueta() : '') }}</small></button></li>
                    @endforeach
                </ul>
            @endif
            <button type="button" class="boton elegir-mesa" data-sentar="">Dejar sin mesa</button>
        </aside>
    </div>

    <form id="mover" method="post" action="" data-ruta="{{ route('invitados.update', ['invitado' => 0]) }}" data-mantener hidden>
        @csrf @method('patch')
        <input type="hidden" name="mesa_id">
    </form>

    <section class="hoja" style="margin-top:2rem" aria-labelledby="t-lista">
        <h2 id="t-lista">Lista de invitados</h2>
        @if ($abierto)
            <details @if ($evento->listaInvitados->isEmpty() || $errors->invitados->any()) open @endif style="margin-bottom:1rem">
                <summary>Sumar invitados</summary>
                <form class="formulario" method="post" action="{{ route('invitados.store', $evento) }}">
                    @csrf
                    <x-campo nombre="nombres" etiqueta="Nombres, uno por renglón" bolsa="invitados">
                        <textarea id="nombres" name="nombres" rows="6" required>{{ old('nombres') }}</textarea>
                    </x-campo>
                    <x-campo nombre="menu" etiqueta="Menú" bolsa="invitados">
                        <select id="menu" name="menu">
                            @foreach (Menu::cases() as $menu)<option value="{{ $menu->value }}">{{ $menu->etiqueta() }}</option>@endforeach
                        </select>
                    </x-campo>
                    <button class="boton principal">Sumar a la lista</button>
                </form>
            </details>
        @endif

        @if ($evento->listaInvitados->isNotEmpty())
            <table class="tabla apilable">
                <thead><tr><th>Nombre</th><th>Mesa</th><th>Asistencia</th><th>Menú</th><th><span class="oculto">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($evento->listaInvitados as $invitado)
                        <tr>
                            <td>{{ $invitado->nombre }}</td>
                            <td data-nombre="Mesa">{{ $mesas->get($invitado->mesa_id)?->nombre ?? 'Sin mesa' }}</td>
                            @foreach (['asistencia' => Asistencia::cases(), 'menu' => Menu::cases()] as $campo => $opciones)
                                <td data-nombre="{{ $campo === 'menu' ? 'Menú' : 'Asistencia' }}">
                                    @if ($abierto)
                                        <form method="post" action="{{ route('invitados.update', $invitado) }}" data-mantener>@csrf @method('patch')
                                            <select name="{{ $campo }}" data-enviar aria-label="{{ $campo === 'menu' ? 'Menú' : 'Asistencia' }} de {{ $invitado->nombre }}" style="width:auto">
                                                @foreach ($opciones as $opcion)<option value="{{ $opcion->value }}" @selected($invitado->{$campo} === $opcion)>{{ $opcion->etiqueta() }}</option>@endforeach
                                            </select>
                                        </form>
                                    @else
                                        {{ $invitado->{$campo}->etiqueta() }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="der">
                                @if ($abierto)
                                    <form method="post" action="{{ route('invitados.destroy', $invitado) }}" data-mantener>@csrf @method('delete')
                                        <button class="enlace peligro" aria-label="Quitar a {{ $invitado->nombre }}">Quitar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</x-layout>
