@php($nuevo = ! $evento->exists)
<x-layout :titulo="$nuevo ? 'Nuevo evento' : 'Editar '.$evento->nombre">
    <div class="titulo"><h1>{{ $nuevo ? 'Nuevo evento' : 'Editar evento' }}</h1></div>
    <form class="hoja formulario" method="post" action="{{ $nuevo ? route('eventos.store') : route('eventos.update', $evento) }}">
        @csrf
        @unless ($nuevo) @method('put') @endunless

        <div class="fila">
            <x-campo nombre="cliente_id" etiqueta="Cliente">
                <select id="cliente_id" name="cliente_id" @error('cliente_id') aria-invalid="true" @enderror>
                    @if ($nuevo)<option value="">Es un cliente nuevo</option>@endif
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}" @selected((int) old('cliente_id', $evento->cliente_id) === $cliente->id)>{{ $cliente->nombre }}</option>
                    @endforeach
                </select>
            </x-campo>
            @if ($nuevo)
                <div class="fila doble" data-si-vacio="cliente_id">
                    <x-campo nombre="cliente_nombre" etiqueta="Nombre y apellido" maxlength="120" />
                    <x-campo nombre="cliente_telefono" etiqueta="Teléfono" tipo="tel" maxlength="40" />
                </div>
            @endif
        </div>

        <div class="fila">
            <x-campo nombre="nombre" etiqueta="Nombre del evento" :valor="$evento->nombre" ayuda="Por ejemplo, Quince de Martina" maxlength="120" required />
            <x-campo nombre="tipo" etiqueta="Tipo">
                <select id="tipo" name="tipo">
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->value }}" @selected(old('tipo', $evento->tipo?->value) === $tipo->value)>{{ $tipo->etiqueta() }}</option>
                    @endforeach
                </select>
            </x-campo>
        </div>

        <div class="fila">
            <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="$fecha" required />
            <x-campo nombre="desde" etiqueta="Empieza" tipo="time" :valor="$evento->inicio?->format('H:i') ?? '21:00'" required />
            <x-campo nombre="hasta" etiqueta="Termina" tipo="time" :valor="$evento->fin?->format('H:i') ?? '05:00'" ayuda="Puede ser al día siguiente" required />
        </div>

        <div class="fila">
            <x-campo nombre="invitados" etiqueta="Invitados" tipo="number" :valor="$evento->invitados" min="1" :max="\App\Models\Salon::actual()->capacidad" :ayuda="'Hasta '.\App\Models\Salon::actual()->capacidad.' personas'" required />
            <x-campo nombre="alquiler" etiqueta="Alquiler del salón" :valor="\App\Support\Pesos::numero($evento->alquiler)" inputmode="numeric" data-pesos required />
            <x-campo nombre="descuento" etiqueta="Descuento" :valor="\App\Support\Pesos::numero($evento->descuento)" inputmode="numeric" data-pesos />
        </div>

        <x-campo nombre="notas" etiqueta="Notas">
            <textarea id="notas" name="notas" maxlength="2000">{{ old('notas', $evento->notas) }}</textarea>
        </x-campo>

        <div class="acciones">
            <button class="boton principal">{{ $nuevo ? 'Crear evento' : 'Guardar cambios' }}</button>
            <a class="boton" href="{{ $nuevo ? route('agenda') : route('eventos.show', $evento) }}">Volver</a>
        </div>
    </form>
</x-layout>
