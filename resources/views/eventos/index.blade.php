<x-layout titulo="Eventos">
    <div class="titulo">
        <h1>Eventos</h1>
        <a class="boton principal" href="{{ route('eventos.create') }}">Nuevo evento</a>
    </div>
    <form class="filtros" method="get" action="{{ route('eventos.index') }}">
        <div class="campo">
            <label for="buscar">Buscar por evento o cliente</label>
            <input id="buscar" name="buscar" type="search" value="{{ $buscar }}">
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos menos cancelados</option>
                @foreach (\App\Enums\EstadoEvento::cases() as $opcion)
                    <option value="{{ $opcion->value }}" @selected($estado === $opcion)>{{ $opcion->etiqueta() }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="pasados">Cuándo</label>
            <select id="pasados" name="pasados">
                <option value="0">Próximos</option>
                <option value="1" @selected($pasados)>Pasados</option>
            </select>
        </div>
        <button class="boton">Buscar</button>
    </form>

    @if ($eventos->isEmpty())
        <p class="vacio">No hay eventos con esos filtros. Probá con otro estado, o mirá los pasados.</p>
    @else
        <div class="hoja">
            <table class="tabla apilable">
                <thead>
                    <tr><th>Evento</th><th>Fecha</th><th>Estado</th><th class="der">Invitados</th><th class="der">Total</th><th class="der">Saldo</th></tr>
                </thead>
                <tbody>
                    @foreach ($eventos as $evento)
                        <tr>
                            <td><a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre }}</a><small>{{ $evento->cliente->nombre }}</small></td>
                            <td data-nombre="Fecha" class="numero">{{ $evento->inicio->translatedFormat('D j M Y, H:i') }}</td>
                            <td data-nombre="Estado"><x-estado :evento="$evento" /></td>
                            <td data-nombre="Invitados" class="der numero">{{ $evento->invitados }}</td>
                            <td data-nombre="Total" class="der numero">@pesos($evento->total())</td>
                            <td data-nombre="Saldo" class="der numero">@pesos($evento->saldo())</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $eventos->links() }}
    @endif
</x-layout>
