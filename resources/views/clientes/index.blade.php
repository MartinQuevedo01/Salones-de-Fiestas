<x-layout titulo="Clientes">
    <div class="titulo">
        <h1>Clientes</h1>
        <a class="boton principal" href="{{ route('clientes.create') }}">Nuevo cliente</a>
    </div>
    <form class="filtros" method="get" action="{{ route('clientes.index') }}">
        <div class="campo">
            <label for="buscar">Buscar por nombre, teléfono o email</label>
            <input id="buscar" name="buscar" type="search" value="{{ $buscar }}">
        </div>
        <button class="boton">Buscar</button>
    </form>
    @if ($clientes->isEmpty())
        <p class="vacio">{{ $buscar === '' ? 'Todavía no hay clientes. Se cargan solos cuando creás un evento.' : 'No hay clientes que coincidan con la búsqueda.' }}</p>
    @else
        <div class="hoja">
            <table class="tabla apilable">
                <thead><tr><th>Nombre</th><th>Teléfono</th><th>Email</th><th class="der">Eventos</th></tr></thead>
                <tbody>
                    @foreach ($clientes as $cliente)
                        <tr>
                            <td><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->nombre }}</a></td>
                            <td data-nombre="Teléfono" class="numero">{{ $cliente->telefono }}</td>
                            <td data-nombre="Email">{{ $cliente->email }}</td>
                            <td data-nombre="Eventos" class="der numero">{{ $cliente->eventos_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $clientes->links() }}
    @endif
</x-layout>
