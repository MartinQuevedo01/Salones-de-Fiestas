@php($nuevo = ! $servicio->exists)
<x-layout :titulo="$nuevo ? 'Nuevo servicio' : 'Editar '.$servicio->nombre">
    <div class="titulo"><h1>{{ $nuevo ? 'Nuevo servicio' : 'Editar servicio' }}</h1></div>
    <form class="hoja formulario" method="post" action="{{ $nuevo ? route('servicios.store') : route('servicios.update', $servicio) }}">
        @csrf
        @unless ($nuevo) @method('put') @endunless
        <x-campo nombre="nombre" etiqueta="Nombre" :valor="$servicio->nombre" maxlength="80" required />
        <x-campo nombre="descripcion" etiqueta="Descripción" :valor="$servicio->descripcion" maxlength="200" />
        <div class="fila">
            <x-campo nombre="modalidad" etiqueta="Cómo se cobra">
                <select id="modalidad" name="modalidad">
                    @foreach (\App\Enums\Modalidad::cases() as $modalidad)
                        <option value="{{ $modalidad->value }}" @selected(old('modalidad', $servicio->modalidad->value) === $modalidad->value)>{{ $modalidad->etiqueta() }}</option>
                    @endforeach
                </select>
            </x-campo>
            <x-campo nombre="precio" etiqueta="Precio" :valor="$servicio->precio === null ? null : \App\Support\Pesos::numero($servicio->precio)" inputmode="numeric" data-pesos required />
        </div>
        <label class="tilde"><input type="checkbox" name="activo" value="1" @checked(old('activo', $servicio->activo))> Ofrecerlo en los presupuestos nuevos</label>
        <div class="acciones">
            <button class="boton principal">{{ $nuevo ? 'Agregar servicio' : 'Guardar cambios' }}</button>
            <a class="boton" href="{{ route('servicios.index') }}">Volver</a>
        </div>
    </form>
</x-layout>
