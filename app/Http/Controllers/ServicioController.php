<?php

namespace App\Http\Controllers;

use App\Enums\Modalidad;
use App\Models\Servicio;
use App\Support\Pesos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServicioController extends Controller
{
    public function index(): View
    {
        return view('servicios.index', [
            'servicios' => Servicio::query()->orderByDesc('activo')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        return view('servicios.form', ['servicio' => new Servicio(['activo' => true, 'modalidad' => Modalidad::Fijo])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Servicio::query()->create($this->validar($request));

        return redirect()->route('servicios.index')->with('aviso', 'Servicio agregado.');
    }

    public function edit(Servicio $servicio): View
    {
        return view('servicios.form', compact('servicio'));
    }

    public function update(Request $request, Servicio $servicio): RedirectResponse
    {
        $servicio->update($this->validar($request));

        return redirect()->route('servicios.index')->with('aviso', 'Servicio actualizado. Los presupuestos ya hechos mantienen su precio.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:200'],
            'modalidad' => ['required', Rule::enum(Modalidad::class)],
            'precio' => ['required', 'pesos'],
        ]);

        return [...$datos, 'precio' => Pesos::leer($datos['precio']), 'activo' => $request->boolean('activo')];
    }
}
