@php($nuevo = ! $cliente->exists)
<x-layout :titulo="$nuevo ? 'Nuevo cliente' : 'Editar '.$cliente->nombre">
    <div class="titulo"><h1>{{ $nuevo ? 'Nuevo cliente' : 'Editar cliente' }}</h1></div>
    <form class="hoja formulario" method="post" action="{{ $nuevo ? route('clientes.store') : route('clientes.update', $cliente) }}">
        @csrf
        @unless ($nuevo) @method('put') @endunless
        <x-campo nombre="nombre" etiqueta="Nombre y apellido" :valor="$cliente->nombre" maxlength="120" required />
        <div class="fila">
            <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" :valor="$cliente->telefono" maxlength="40" />
            <x-campo nombre="email" etiqueta="Email" tipo="email" :valor="$cliente->email" maxlength="120" />
        </div>
        <x-campo nombre="notas" etiqueta="Notas"><textarea id="notas" name="notas" maxlength="2000">{{ old('notas', $cliente->notas) }}</textarea></x-campo>
        <div class="acciones">
            <button class="boton principal">{{ $nuevo ? 'Crear cliente' : 'Guardar cambios' }}</button>
            <a class="boton" href="{{ $nuevo ? route('clientes.index') : route('clientes.show', $cliente) }}">Volver</a>
        </div>
    </form>
</x-layout>
