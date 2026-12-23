<?php

namespace App\Http\Controllers;

use App\Acciones\Cuenta;
use App\Enums\Modalidad;
use App\Models\Evento;
use App\Models\Renglon;
use App\Models\Servicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RenglonController extends Controller
{
    public function __construct(private Cuenta $cuenta) {}

    public function store(Request $request, Evento $evento): RedirectResponse
    {
        $this->cuenta->asegurarAbierto($evento);

        $datos = $request->validateWithBag('renglon', [
            'servicio_id' => ['required', Rule::exists('servicios', 'id')->where('activo', true)],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $servicio = Servicio::query()->findOrFail($datos['servicio_id']);

        $evento->renglones()->create([
            'servicio_id' => $servicio->id,
            'nombre' => $servicio->nombre,
            'modalidad' => $servicio->modalidad,
            'precio' => $servicio->precio,
            'cantidad' => $servicio->modalidad === Modalidad::Fijo ? ($datos['cantidad'] ?? 1) : 1,
        ]);

        return back()->with('aviso', "{$servicio->nombre} sumado al presupuesto.");
    }

    public function destroy(Renglon $renglon): RedirectResponse
    {
        $evento = $renglon->evento()->firstOrFail();
        $this->cuenta->asegurarAbierto($evento);

        DB::transaction(function () use ($renglon, $evento) {
            $renglon->delete();
            $this->cuenta->asegurarTotalCubierto($evento);
        });

        return back()->with('aviso', "{$renglon->nombre} quitado del presupuesto.");
    }
}
