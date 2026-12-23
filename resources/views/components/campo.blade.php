@props(['nombre', 'etiqueta', 'tipo' => 'text', 'valor' => null, 'ayuda' => null, 'bolsa' => 'default'])
@php($error = $errors->getBag($bolsa)->first($nombre))
<div class="campo">
    <label for="{{ $nombre }}">{{ $etiqueta }}</label>
    @if (trim($slot) !== '')
        {{ $slot }}
    @else
        <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}" value="{{ old($nombre, $valor) }}"
            @if ($error) aria-invalid="true" aria-describedby="{{ $nombre }}-fallo" @elseif ($ayuda) aria-describedby="{{ $nombre }}-ayuda" @endif
            {{ $attributes }}>
    @endif
    @if ($error)
        <p class="fallo" id="{{ $nombre }}-fallo">{{ $error }}</p>
    @elseif ($ayuda)
        <p class="ayuda" id="{{ $nombre }}-ayuda">{{ $ayuda }}</p>
    @endif
</div>
