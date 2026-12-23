<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Exceptions\ReglaDelSalon;
use App\Models\Salon;
use App\Models\User;
use App\Support\Pesos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ConfiguracionController extends Controller
{
    public function edit(): View
    {
        return view('configuracion', [
            'salon' => Salon::actual(),
            'usuarios' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'direccion' => ['nullable', 'string', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'capacidad' => ['required', 'integer', 'min:1', 'max:5000'],
            'minutos_entre_eventos' => ['required', 'integer', 'min:0', 'max:1440'],
            'porcentaje_senia' => ['required', 'integer', 'min:1', 'max:100'],
            'dias_validez_presupuesto' => ['required', 'integer', 'min:1', 'max:365'],
            'alquiler_base' => ['required', 'pesos'],
        ]);

        Salon::actual()->update([...$datos, 'alquiler_base' => Pesos::leer($datos['alquiler_base'])]);

        return back()->with('aviso', 'Datos del salón guardados.');
    }

    public function agregarUsuario(Request $request): RedirectResponse
    {
        $usuario = User::query()->create($request->validateWithBag('usuario', [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')],
            'password' => ['required', Password::min(8)],
            'rol' => ['required', Rule::enum(Rol::class)],
        ]));

        return back()->with('aviso', "{$usuario->name} ya puede ingresar.");
    }

    public function quitarUsuario(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->is($request->user())) {
            throw new ReglaDelSalon('No podés quitar tu propio usuario.');
        }

        $usuario->delete();

        return back()->with('aviso', "{$usuario->name} ya no tiene acceso.");
    }
}
