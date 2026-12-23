@props(['evento'])
<span class="estado {{ $evento->claveEstado() }}">{{ $evento->textoEstado() }}</span>
