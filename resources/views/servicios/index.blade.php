<x-layout titulo="Servicios">
    <div class="titulo">
        <div><h1>Servicios</h1><p>La lista de precios que se usa para armar los presupuestos.</p></div>
        @can('administrar')<a class="boton principal" href="{{ route('servicios.create') }}">Nuevo servicio</a>@endcan
    </div>
    @if ($servicios->isEmpty())
        <p class="vacio">Todavía no hay servicios. Cargá lo que ofrece el salón: menú, música, decoración.</p>
    @else
        <div class="hoja">
            <table class="tabla apilable">
                <thead><tr><th>Servicio</th><th>Se cobra</th><th class="der">Precio</th>@can('administrar')<th><span class="oculto">Acciones</span></th>@endcan</tr></thead>
                <tbody>
                    @foreach ($servicios as $servicio)
                        <tr @unless ($servicio->activo) class="suave" @endunless>
                            <td>{{ $servicio->nombre }}{{ $servicio->activo ? '' : ' (no se ofrece)' }}@if ($servicio->descripcion)<small>{{ $servicio->descripcion }}</small>@endif</td>
                            <td data-nombre="Se cobra">{{ $servicio->modalidad->etiqueta() }}</td>
                            <td data-nombre="Precio" class="der numero">@pesos($servicio->precio)</td>
                            @can('administrar')<td class="der"><a href="{{ route('servicios.edit', $servicio) }}" aria-label="Editar {{ $servicio->nombre }}">Editar</a></td>@endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layout>
