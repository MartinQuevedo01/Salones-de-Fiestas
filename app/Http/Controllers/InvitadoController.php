<?php

namespace App\Http\Controllers;

use App\Acciones\Cuenta;
use App\Enums\Asistencia;
use App\Enums\Menu;
use App\Exceptions\ReglaDelSalon;
use App\Models\Evento;
use App\Models\Invitado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InvitadoController extends Controller
{
    /** Carga una lista pegada, con un nombre por renglón. */
    public function store(Request $request, Evento $evento, Cuenta $cuenta): RedirectResponse
    {
        $cuenta->asegurarAbierto($evento);

        $datos = $request->validateWithBag('invitados', [
            'nombres' => ['required', 'string', 'max:20000'],
            'menu' => ['required', Rule::enum(Menu::class)],
        ]);

        $existentes = $evento->listaInvitados()->pluck('nombre')->map(fn ($nombre) => Str::lower($nombre))->flip();

        $nuevos = Str::of($datos['nombres'])
            ->explode("\n")
            ->map(fn (string $nombre) => Str::of($nombre)->squish()->limit(120, '')->toString())
            ->filter()
            ->unique(fn (string $nombre) => Str::lower($nombre))
            ->reject(fn (string $nombre) => $existentes->has(Str::lower($nombre)));

        DB::transaction(fn () => $nuevos->each(
            fn (string $nombre) => $evento->listaInvitados()->create(['nombre' => $nombre, 'menu' => $datos['menu']])
        ));

        return back()->with('aviso', match ($nuevos->count()) {
            0 => 'Esos nombres ya estaban en la lista.',
            1 => $nuevos->first().' sumado a la lista.',
            default => $nuevos->count().' invitados sumados a la lista.',
        });
    }

    public function update(Request $request, Invitado $invitado): RedirectResponse
    {
        $datos = $request->validate([
            'asistencia' => ['sometimes', Rule::enum(Asistencia::class)],
            'menu' => ['sometimes', Rule::enum(Menu::class)],
            'mesa_id' => ['sometimes', 'nullable', Rule::exists('mesas', 'id')->where('evento_id', $invitado->evento_id)],
        ]);

        DB::transaction(function () use ($invitado, $datos) {
            $invitado->fill($datos);

            if ($invitado->asistencia === Asistencia::NoAsiste) {
                $invitado->mesa_id = null; // Si no viene, libera el lugar
            }

            if ($invitado->mesa_id && $invitado->isDirty('mesa_id')) {
                $mesa = $invitado->evento()->firstOrFail()->mesas()->lockForUpdate()->findOrFail($invitado->mesa_id);

                if ($mesa->invitados()->count() >= $mesa->lugares) {
                    throw new ReglaDelSalon("{$mesa->nombre} está completa.");
                }
            }

            $invitado->save();
        });

        return back();
    }

    public function destroy(Invitado $invitado): RedirectResponse
    {
        $invitado->delete();

        return back()->with('aviso', "{$invitado->nombre} quitado de la lista.");
    }
}
