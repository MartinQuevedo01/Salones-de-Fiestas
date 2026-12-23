<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaDelSalon;
use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));

        return view('clientes.index', [
            'buscar' => $buscar,
            'clientes' => Cliente::query()
                ->withCount('eventos')
                ->when($buscar !== '', fn ($consulta) => $consulta
                    ->whereLike('nombre', "%{$buscar}%")
                    ->orWhereLike('telefono', "%{$buscar}%")
                    ->orWhereLike('email', "%{$buscar}%"))
                ->orderBy('nombre')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('clientes.form', ['cliente' => new Cliente]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cliente = Cliente::query()->create($this->validar($request));

        return redirect()->route('clientes.show', $cliente)->with('aviso', 'Cliente guardado.');
    }

    public function show(Cliente $cliente): View
    {
        return view('clientes.show', ['cliente' => $cliente->load('eventos.renglones', 'eventos.pagos')]);
    }

    public function edit(Cliente $cliente): View
    {
        return view('clientes.form', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($this->validar($request));

        return redirect()->route('clientes.show', $cliente)->with('aviso', 'Cambios guardados.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        if ($cliente->eventos()->exists()) {
            throw new ReglaDelSalon('No se puede eliminar: el cliente tiene eventos cargados.');
        }

        $cliente->delete();

        return redirect()->route('clientes.index')->with('aviso', "{$cliente->nombre} eliminado.");
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
