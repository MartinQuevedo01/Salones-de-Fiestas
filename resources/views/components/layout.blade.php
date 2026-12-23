@props(['titulo', 'cabecera' => null])
@php
    $secciones = [
        'agenda' => ['Agenda', 'agenda'],
        'eventos' => ['Eventos', 'eventos.index'],
        'clientes' => ['Clientes', 'clientes.index'],
        'servicios' => ['Servicios', 'servicios.index'],
    ];

    if (auth()->user()->can('administrar')) {
        $secciones['ingresos'] = ['Ingresos', 'ingresos'];
        $secciones['configuracion'] = ['Configuración', 'configuracion.edit'];
    }

    $actual = request()->segment(1);
@endphp
<x-base :titulo="$titulo">
    <header class="franja">
        <div class="ancho">
            <div class="barra">
                <a class="marca" href="{{ route('agenda') }}">{{ \App\Models\Salon::actual()->nombre }}</a>
                <nav class="menu" aria-label="Secciones">
                    @foreach ($secciones as $clave => [$texto, $ruta])
                        <a href="{{ route($ruta) }}" @if ($actual === $clave) aria-current="page" @endif>{{ $texto }}</a>
                    @endforeach
                </nav>
                <form class="sesion" method="post" action="{{ route('salir') }}">
                    @csrf
                    <span>{{ auth()->user()->name }}, {{ mb_strtolower(auth()->user()->rol->etiqueta()) }}</span>
                    <button>Salir</button>
                </form>
            </div>
            {{ $cabecera }}
        </div>
    </header>
    <main class="ancho">
        @if (session('aviso'))
            <p class="mensaje" role="status">{{ session('aviso') }}</p>
        @endif
        @error('regla')
            <p class="mensaje error" role="alert">{{ $message }}</p>
        @enderror
        {{ $slot }}
    </main>
</x-base>
