<x-layout :titulo="$cliente->nombre">
    <div class="titulo">
        <h1>{{ $cliente->nombre }}</h1>
        <div class="acciones">
            <a class="boton" href="{{ route('clientes.edit', $cliente) }}">Editar</a>
            <a class="boton principal" href="{{ route('eventos.create', ['cliente' => $cliente->id]) }}">Nuevo evento</a>
        </div>
    </div>
    <dl class="datos">
        <div><dt>Teléfono</dt><dd class="numero">{{ $cliente->telefono ?: 'Sin cargar' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $cliente->email ?: 'Sin cargar' }}</dd></div>
    </dl>
    @if ($cliente->notas)<p class="notas">{{ $cliente->notas }}</p>@endif
    <section class="hoja">
        <h2>Eventos</h2>
        @if ($cliente->eventos->isEmpty())
            <p class="suave">Todavía no tiene eventos.</p>
            <form method="post" action="{{ route('clientes.destroy', $cliente) }}" data-confirmar="¿Eliminar a {{ $cliente->nombre }}?" data-accion="Eliminar cliente">@csrf @method('delete')
                <button class="enlace peligro">Eliminar cliente</button>
            </form>
        @else
            <table class="tabla apilable">
                <thead><tr><th>Evento</th><th>Fecha</th><th>Estado</th><th class="der">Total</th><th class="der">Saldo</th></tr></thead>
                <tbody>
                    @foreach ($cliente->eventos as $evento)
                        <tr>
                            <td><a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre }}</a></td>
                            <td data-nombre="Fecha" class="numero">{{ $evento->inicio->translatedFormat('j M Y') }}</td>
                            <td data-nombre="Estado"><x-estado :evento="$evento" /></td>
                            <td data-nombre="Total" class="der numero">@pesos($evento->total())</td>
                            <td data-nombre="Saldo" class="der numero">@pesos($evento->saldo())</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</x-layout>
