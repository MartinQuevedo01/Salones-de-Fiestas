<x-base titulo="Ingresar">
    <div class="portada">
        <div class="guirnalda" aria-hidden="true" style="overflow:hidden">
            <div class="guirnalda-luces" style="margin-inline:auto">
                <x-cable />
                @foreach ([1, 1, 0, 1, 1, 1, 0, 1, 1, 0, 1, 1] as $i => $encendida)
                    <span @class(['luz', 'vendido' => $encendida]) style="--i:{{ $i }}"><x-foco /></span>
                @endforeach
            </div>
        </div>
        <div class="caja">
            <h1>{{ \App\Models\Salon::actual()->nombre }}</h1>
            <p>Agenda, presupuestos y cobros del salón.</p>
            <div class="hoja">
                <form class="formulario" method="post" action="{{ route('ingresar') }}">
                    @csrf
                    <x-campo nombre="email" etiqueta="Email" tipo="email" autocomplete="username" required autofocus />
                    <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="current-password" required />
                    <label class="tilde"><input type="checkbox" name="recordar" value="1"> Seguir conectado en este equipo</label>
                    <button class="boton principal">Ingresar</button>
                </form>
                @if (config('salon.demo'))
                    <div class="pruebas">
                        <p>Es una versión de prueba, con datos inventados. Entrá con uno de estos usuarios:</p>
                        @foreach (['duenio@salon.test' => 'Entrar como dueño', 'recepcion@salon.test' => 'Entrar como recepción'] as $email => $texto)
                            <form method="post" action="{{ route('ingresar') }}">
                                @csrf
                                <input type="hidden" name="email" value="{{ $email }}">
                                <input type="hidden" name="password" value="salon1234">
                                <button class="boton">{{ $texto }}</button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-base>
