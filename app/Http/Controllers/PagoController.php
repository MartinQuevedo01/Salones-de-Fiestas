<?php

namespace App\Http\Controllers;

use App\Acciones\Cuenta;
use App\Enums\MedioPago;
use App\Models\Evento;
use App\Models\Pago;
use App\Support\Pesos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PagoController extends Controller
{
    public function store(Request $request, Evento $evento, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validateWithBag('pago', [
            'importe' => ['required', 'pesos', fn ($campo, $valor, $falla) => Pesos::leer($valor) === 0 ? $falla('El importe tiene que ser mayor que cero.') : null],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'medio' => ['required', Rule::enum(MedioPago::class)],
            'detalle' => ['nullable', 'string', 'max:120'],
        ], ['fecha.before_or_equal' => 'La fecha del pago no puede ser futura.']);

        $estabaConfirmado = $evento->confirmado();

        $pago = $cuenta->registrarPago($evento, [
            ...$datos,
            'importe' => Pesos::leer($datos['importe']),
            'user_id' => $request->user()->id,
        ]);

        return back()->with('aviso', 'Pago de '.Pesos::mostrar($pago->importe).' registrado.'
            .(! $estabaConfirmado && $evento->confirmado() ? ' Con la seña cubierta, la fecha quedó confirmada.' : ''));
    }

    public function destroy(Pago $pago): RedirectResponse
    {
        $pago->delete();

        return back()->with('aviso', 'Pago de '.Pesos::mostrar($pago->importe).' anulado.');
    }
}
