@props(['titulo' => null])
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ? $titulo.' - ' : '' }}{{ \App\Models\Salon::actual()->nombre }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
{{ $slot }}
<dialog id="confirmar">
    <p></p>
    <div class="acciones">
        <button type="button" class="boton principal peligro" value="si"></button>
        <button type="button" class="boton" value="no">Volver</button>
    </div>
</dialog>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
