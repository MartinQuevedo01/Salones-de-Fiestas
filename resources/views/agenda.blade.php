<x-layout titulo="Agenda">
    <x-slot:cabecera>
        <section class="guirnalda" aria-labelledby="sabados">
            <div class="guirnalda-titulo">
                <h2 id="sabados">Próximos sábados</h2>
                <p>Encendido, vendido. Apagado, todavía libre.</p>
            </div>
            <div class="guirnalda-tira">
                <ul class="guirnalda-luces">
                    <x-cable />
                    @foreach ($sabados as $i => $sabado)
                        <li>
                            <a @class(['luz', 'vendido' => $sabado->confirmado]) style="--i:{{ $i }}"
                                href="{{ $sabado->confirmado ? route('eventos.show', $sabado->confirmado) : route('eventos.create', ['fecha' => $sabado->fecha->toDateString()]) }}">
                                <x-foco />
                                <strong>{{ $sabado->fecha->translatedFormat('j M') }}</strong>
                                <span>
                                    @if ($sabado->confirmado)
                                        {{ $sabado->confirmado->nombre }}
                                    @elseif ($sabado->pendientes)
                                        Libre, con {{ $sabado->pendientes }} {{ $sabado->pendientes === 1 ? 'interesado' : 'interesados' }}
                                    @else
                                        Libre
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </x-slot:cabecera>

    <div class="titulo">
        <h1>{{ ucfirst($mes->translatedFormat('F Y')) }}</h1>
        <div class="acciones">
            <a class="boton" href="{{ route('agenda', ['mes' => $mes->subMonth()->format('Y-m')]) }}">Mes anterior</a>
            <a class="boton" href="{{ route('agenda') }}">Hoy</a>
            <a class="boton" href="{{ route('agenda', ['mes' => $mes->addMonth()->format('Y-m')]) }}">Mes siguiente</a>
            <a class="boton principal" href="{{ route('eventos.create') }}">Nuevo evento</a>
        </div>
    </div>

    <table class="calendario">
        <thead>
            <tr>
                @foreach (['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'] as $dia)
                    <th scope="col">{{ $dia }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($semanas as $semana)
                <tr>
                    @foreach ($semana as $dia)
                        @php($citas = $eventos->get($dia->toDateString(), collect()))
                        <td @class(['ajeno' => ! $dia->isSameMonth($mes), 'hoy' => $dia->isToday(), 'sin-citas' => $citas->isEmpty()])>
                            @if ($dia->isBefore(today()))
                                <span class="dia"><span class="corto">{{ $dia->translatedFormat('D') }}</span>{{ $dia->day }}</span>
                            @else
                                <a class="dia" href="{{ route('eventos.create', ['fecha' => $dia->toDateString()]) }}"
                                    aria-label="Nuevo evento el {{ $dia->translatedFormat('j \d\e F') }}"><span class="corto">{{ $dia->translatedFormat('D') }}</span>{{ $dia->day }}</a>
                            @endif
                            @foreach ($citas as $evento)
                                <a class="cita {{ $evento->claveEstado() }}" href="{{ route('eventos.show', $evento) }}">
                                    <b>{{ $evento->inicio->format('H:i') }}</b> {{ $evento->nombre }}<span class="oculto">, {{ $evento->textoEstado() }}</span>
                                </a>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ($eventos->flatten()->isEmpty())
        <p class="vacio">No hay eventos este mes. Tocá un día para cargar el primero.</p>
    @endif
    <div class="referencias" aria-hidden="true">
        <span class="estado consulta">Consulta</span>
        <span class="estado presupuestado">Presupuestado</span>
        <span class="estado confirmado">Confirmado</span>
        <span class="estado realizado">Realizado</span>
    </div>
</x-layout>
