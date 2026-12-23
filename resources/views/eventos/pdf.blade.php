@php
    use App\Support\Pesos;
    $total = $evento->total();
@endphp
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <title>Presupuesto {{ $evento->nombre }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font: 11pt/1.45 'DejaVu Sans', sans-serif; color: #13292d; font-size: 10pt; }
        .franja { background: #10333a; color: #fff; padding: 34px 48px 26px; }
        .franja h1 { margin: 0; font-size: 21pt; line-height: 1.2; }
        .franja p { margin: 4px 0 0; color: #c9dadc; }
        .hilo { height: 5px; background: #ffc24b; }
        .cuerpo { padding: 28px 48px; }
        h2 { margin: 0 0 4px; font-size: 15pt; }
        table { width: 100%; border-collapse: collapse; }
        .datos td { padding: 3px 0; vertical-align: top; }
        .datos td:first-child { width: 95px; color: #50656a; }
        .items { margin-top: 22px; }
        .items th { border-bottom: 1.5px solid #13292d; padding: 6px 0; text-align: left; font-size: 9.5pt; }
        .items td { border-bottom: 1px solid #ccd8d6; padding: 8px 0; }
        .items .der, .items th.der { text-align: right; }
        .items .total td { border: 0; padding-top: 12px; font-size: 14pt; font-weight: bold; }
        .condiciones { margin-top: 26px; padding: 14px 18px; background: #f1f5f4; }
        .condiciones p { margin: 0 0 5px; }
    </style>
</head>
<body>
    <div class="franja">
        <h1>{{ $salon->nombre }}</h1>
        <p>{{ collect([$salon->direccion, $salon->telefono, $salon->email])->filter()->join('  |  ') }}</p>
    </div>
    <div class="hilo"></div>
    <div class="cuerpo">
        <h2>Presupuesto para {{ $evento->nombre }}</h2>
        <table class="datos">
            <tr><td>Cliente</td><td>{{ $evento->cliente->nombre }}</td></tr>
            <tr><td>Fecha</td><td>{{ ucfirst($evento->inicio->translatedFormat('l j \d\e F \d\e Y')) }}, de {{ $evento->inicio->format('H:i') }} a {{ $evento->fin->format('H:i') }}</td></tr>
            <tr><td>Invitados</td><td>{{ $evento->invitados }}</td></tr>
        </table>

        <table class="items">
            <thead><tr><th>Servicio</th><th class="der">Precio</th><th class="der">Cantidad</th><th class="der">Importe</th></tr></thead>
            <tbody>
                <tr><td>Alquiler del salón</td><td></td><td></td><td class="der">{{ Pesos::mostrar($evento->alquiler) }}</td></tr>
                @foreach ($evento->renglones as $renglon)
                    <tr>
                        <td>{{ $renglon->nombre }}</td>
                        <td class="der">{{ Pesos::mostrar($renglon->precio) }}</td>
                        <td class="der">{{ $renglon->unidades($evento->invitados) }}</td>
                        <td class="der">{{ Pesos::mostrar($renglon->importe($evento->invitados)) }}</td>
                    </tr>
                @endforeach
                @if ($evento->descuento)
                    <tr><td colspan="3">Descuento</td><td class="der">-{{ Pesos::mostrar($evento->descuento) }}</td></tr>
                @endif
                <tr class="total"><td colspan="3">Total</td><td class="der">{{ Pesos::mostrar($total) }}</td></tr>
            </tbody>
        </table>

        <div class="condiciones">
            @if ($evento->confirmado())
                <p><strong>Fecha confirmada.</strong> Pagado {{ Pesos::mostrar($evento->pagado()) }}. Saldo {{ Pesos::mostrar($evento->saldo()) }}.</p>
            @else
                <p><strong>La fecha se reserva con una seña de {{ Pesos::mostrar($evento->senia()) }}</strong> ({{ $salon->porcentaje_senia }}% del total).</p>
                <p>Presupuesto válido hasta el {{ now()->addDays($salon->dias_validez_presupuesto)->translatedFormat('j \d\e F \d\e Y') }}, sujeto a que la fecha siga disponible.</p>
            @endif
            <p style="margin:0">Emitido el {{ now()->translatedFormat('j \d\e F \d\e Y') }}. Los precios por invitado se ajustan a la cantidad final.</p>
        </div>
    </div>
</body>
</html>
