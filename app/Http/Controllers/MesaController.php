<?php

namespace App\Http\Controllers;

use App\Acciones\Cuenta;
use App\Enums\Asistencia;
use App\Enums\Menu;
use App\Models\Evento;
use App\Models\Mesa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MesaController extends Controller
{
    private const MAXIMO = 60;

    public function index(Evento $evento): View
    {
        $evento->load('mesas.invitados', 'listaInvitados');
        $van = $evento->listaInvitados->reject(fn ($invitado) => $invitado->asistencia === Asistencia::NoAsiste);

        return view('eventos.mesas', [
            'evento' => $evento,
            'van' => $van,
            'sinMesa' => $van->whereNull('mesa_id'),
            'menus' => collect(Menu::cases())
                ->map(fn (Menu $menu) => (object) ['menu' => $menu, 'cantidad' => $van->where('menu', $menu)->count()])
                ->filter(fn ($fila) => $fila->cantidad > 0),
        ]);
    }

    /** Agrega varias mesas iguales de una vez, numeradas a continuación de las que hay. */
    public function store(Request $request, Evento $evento, Cuenta $cuenta): RedirectResponse
    {
        $cuenta->asegurarAbierto($evento);
        $hay = $evento->mesas()->count();

        $datos = $request->validateWithBag('mesas', [
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.max(1, self::MAXIMO - $hay)],
            'lugares' => ['required', 'integer', 'min:2', 'max:14'],
        ]);

        $usados = $evento->mesas()->pluck('nombre');
        $numero = 0;

        for ($i = 0; $i < $datos['cantidad']; $i++) {
            do {
                $numero++;
            } while ($usados->contains("Mesa {$numero}"));

            $evento->mesas()->create(['nombre' => "Mesa {$numero}", 'lugares' => $datos['lugares']]);
        }

        return back()->with('aviso', $datos['cantidad'] == 1 ? 'Mesa agregada.' : "{$datos['cantidad']} mesas agregadas.");
    }

    public function destroy(Mesa $mesa): RedirectResponse
    {
        $mesa->delete();

        return back()->with('aviso', "{$mesa->nombre} eliminada. Sus invitados quedaron sin mesa.");
    }
}
