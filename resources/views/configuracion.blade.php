<x-layout titulo="Configuración">
    <div class="titulo"><h1>Configuración</h1></div>
    <div class="pila">
        <section class="hoja" aria-labelledby="t-salon">
            <h2 id="t-salon">Datos del salón</h2>
            <form class="formulario" method="post" action="{{ route('configuracion.update') }}">
                @csrf @method('put')
                <div class="fila">
                    <x-campo nombre="nombre" etiqueta="Nombre" :valor="$salon->nombre" maxlength="80" required />
                    <x-campo nombre="direccion" etiqueta="Dirección" :valor="$salon->direccion" maxlength="160" />
                </div>
                <div class="fila">
                    <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" :valor="$salon->telefono" maxlength="40" />
                    <x-campo nombre="email" etiqueta="Email" tipo="email" :valor="$salon->email" maxlength="120" />
                </div>
                <div class="fila">
                    <x-campo nombre="capacidad" etiqueta="Capacidad" tipo="number" :valor="$salon->capacidad" min="1" max="5000" ayuda="Personas" required />
                    <x-campo nombre="alquiler_base" etiqueta="Alquiler habitual" :valor="\App\Support\Pesos::numero($salon->alquiler_base)" inputmode="numeric" data-pesos ayuda="Se propone en cada evento nuevo" required />
                </div>
                <div class="fila">
                    <x-campo nombre="minutos_entre_eventos" etiqueta="Tiempo entre eventos" tipo="number" :valor="$salon->minutos_entre_eventos" min="0" max="1440" ayuda="Minutos para limpiar y armar" required />
                    <x-campo nombre="porcentaje_senia" etiqueta="Seña" tipo="number" :valor="$salon->porcentaje_senia" min="1" max="100" ayuda="Porcentaje que confirma la fecha" required />
                    <x-campo nombre="dias_validez_presupuesto" etiqueta="Validez del presupuesto" tipo="number" :valor="$salon->dias_validez_presupuesto" min="1" max="365" ayuda="Días" required />
                </div>
                <div><button class="boton principal">Guardar cambios</button></div>
            </form>
        </section>

        <section class="hoja" aria-labelledby="t-usuarios">
            <h2 id="t-usuarios">Usuarios</h2>
            <p class="suave">Recepción maneja la agenda, los clientes y los cobros. Solo el dueño ve los ingresos, cambia precios y anula pagos.</p>
            <table class="tabla apilable">
                <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th><span class="oculto">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($usuarios as $usuario)
                        <tr>
                            <td>{{ $usuario->name }}</td>
                            <td data-nombre="Email">{{ $usuario->email }}</td>
                            <td data-nombre="Rol">{{ $usuario->rol->etiqueta() }}</td>
                            <td class="der">
                                @unless ($usuario->is(auth()->user()))
                                    <form method="post" action="{{ route('configuracion.usuarios.destroy', $usuario) }}" data-confirmar="¿Quitarle el acceso a {{ $usuario->name }}?" data-accion="Quitar acceso">@csrf @method('delete')
                                        <button class="enlace peligro" style="padding:0">Quitar acceso</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <details style="margin-top:1rem" @if ($errors->usuario->any()) open @endif>
                <summary>Agregar un usuario</summary>
                <form class="formulario" method="post" action="{{ route('configuracion.usuarios.store') }}">
                    @csrf
                    <div class="fila">
                        <x-campo nombre="name" etiqueta="Nombre" bolsa="usuario" maxlength="80" required />
                        <x-campo nombre="email" etiqueta="Email" tipo="email" bolsa="usuario" maxlength="120" required />
                    </div>
                    <div class="fila">
                        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" bolsa="usuario" ayuda="Ocho caracteres o más" autocomplete="new-password" required />
                        <x-campo nombre="rol" etiqueta="Rol" bolsa="usuario">
                            <select id="rol" name="rol">@foreach (array_reverse(\App\Enums\Rol::cases()) as $rol)<option value="{{ $rol->value }}" @selected(old('rol') === $rol->value)>{{ $rol->etiqueta() }}</option>@endforeach</select>
                        </x-campo>
                    </div>
                    <div><button class="boton principal">Agregar usuario</button></div>
                </form>
            </details>
        </section>
    </div>
</x-layout>
