<?php

namespace App\Http\Controllers;

use App\Acciones\Agenda;
use App\Acciones\Cuenta;
use App\Enums\EstadoEvento;
use App\Enums\TipoEvento;
use App\Exceptions\ReglaDelSalon;
use App\Http\Requests\EventoRequest;
use App\Models\Cliente;
use App\Models\Evento;
use App\Models\Salon;
use App\Models\Servicio;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class EventoController extends Controller
{
    public function __construct(private Agenda $agenda, private Cuenta $cuenta) {}

    public function index(Request $request): View
    {
        $estado = EstadoEvento::tryFrom((string) $request->query('estado'));
        $buscar = trim((string) $request->query('buscar'));
        $pasados = $request->boolean('pasados');

        $eventos = Evento::query()
            ->with('cliente', 'renglones', 'pagos')
            ->when($estado, fn ($consulta) => $consulta->where('estado', $estado), fn ($consulta) => $consulta->vigentes())
            ->when($buscar !== '', fn ($consulta) => $consulta->where(fn ($o) => $o
                ->whereLike('nombre', "%{$buscar}%")
                ->orWhereHas('cliente', fn ($cliente) => $cliente->whereLike('nombre', "%{$buscar}%"))))
            ->when(
                $pasados,
                fn ($consulta) => $consulta->where('fin', '<', now())->orderByDesc('inicio'),
                fn ($consulta) => $consulta->where('fin', '>=', now())->orderBy('inicio'),
            )
            ->paginate(15)
            ->withQueryString();

        return view('eventos.index', compact('eventos', 'estado', 'buscar', 'pasados'));
    }

    public function create(Request $request): View
    {
        $evento = new Evento([
            'cliente_id' => $request->integer('cliente') ?: null,
            'alquiler' => Salon::actual()->alquiler_base,
        ]);

        return view('eventos.form', [
            'evento' => $evento,
            'fecha' => $request->date('fecha')?->toDateString(),
            'clientes' => Cliente::query()->orderBy('nombre')->get(['id', 'nombre']),
            'tipos' => TipoEvento::cases(),
        ]);
    }

    public function store(EventoRequest $request): RedirectResponse
    {
        $datos = $request->datosDelEvento();
        $this->agenda->asegurarLibre($datos['inicio'], $datos['fin']);

        $evento = DB::transaction(function () use ($request, $datos) {
            $cliente = $request->filled('cliente_id')
                ? Cliente::query()->findOrFail($request->integer('cliente_id'))
                : Cliente::query()->create([
                    'nombre' => $request->input('cliente_nombre'),
                    'telefono' => $request->input('cliente_telefono'),
                ]);

            return $cliente->eventos()->create($datos);
        });

        return redirect()->route('eventos.show', $evento)->with('aviso', 'Evento creado. Ahora sumá los servicios al presupuesto.');
    }

    public function show(Evento $evento): View
    {
        $evento->load('cliente', 'renglones', 'pagos.usuario', 'mesas', 'listaInvitados');

        return view('eventos.show', [
            'evento' => $evento,
            'servicios' => Servicio::query()->where('activo', true)->orderBy('nombre')->get(),
            'superpuestos' => $evento->confirmado() || $evento->cancelado() || $evento->fin->isPast()
                ? collect()
                : $this->agenda->superpuestos($evento->inicio, $evento->fin, $evento),
        ]);
    }

    public function edit(Evento $evento): View
    {
        return view('eventos.form', [
            'evento' => $evento,
            'fecha' => $evento->inicio->toDateString(),
            'clientes' => Cliente::query()->orderBy('nombre')->get(['id', 'nombre']),
            'tipos' => TipoEvento::cases(),
        ]);
    }

    public function update(EventoRequest $request, Evento $evento): RedirectResponse
    {
        $this->cuenta->asegurarAbierto($evento);
        $datos = $request->datosDelEvento();

        $this->agenda->enTurno(function () use ($evento, $request, $datos) {
            $seMueve = ! $evento->inicio->equalTo($datos['inicio']) || ! $evento->fin->equalTo($datos['fin']);

            if ($evento->confirmado() && $seMueve) {
                $this->agenda->asegurarLibre($datos['inicio'], $datos['fin'], $evento);
            }

            $evento->fill($datos);
            $evento->cliente_id = $request->integer('cliente_id') ?: $evento->cliente_id;
            $evento->save();
            $this->cuenta->asegurarTotalCubierto($evento);
        });

        return redirect()->route('eventos.show', $evento)->with('aviso', 'Cambios guardados.');
    }

    // ---------- Estados ----------

    public function presupuestar(Evento $evento): RedirectResponse
    {
        if ($evento->estado !== EstadoEvento::Consulta) {
            throw new ReglaDelSalon('Este evento ya no es una consulta.');
        }

        $evento->estado = EstadoEvento::Presupuestado;
        $evento->save();

        return back()->with('aviso', 'Quedó como presupuestado.');
    }

    public function cancelar(Evento $evento): RedirectResponse
    {
        if ($evento->realizado()) {
            throw new ReglaDelSalon('El evento ya se hizo: no se puede cancelar.');
        }

        $evento->estado = EstadoEvento::Cancelado;
        $evento->save();

        return back()->with('aviso', 'Evento cancelado. La fecha quedó libre.');
    }

    public function reabrir(Evento $evento): RedirectResponse
    {
        if (! $evento->cancelado()) {
            throw new ReglaDelSalon('El evento no está cancelado.');
        }

        // Si ya había dejado la seña recupera la fecha, siempre que siga libre
        if ($evento->total() > 0 && $evento->pagado() >= $evento->senia()) {
            $this->agenda->confirmar($evento);

            return back()->with('aviso', 'Evento reabierto y confirmado otra vez.');
        }

        $evento->estado = EstadoEvento::Presupuestado;
        $evento->save();

        return back()->with('aviso', 'Evento reabierto como presupuesto.');
    }

    public function pdf(Evento $evento): Response
    {
        $evento->load('cliente', 'renglones', 'pagos');

        return Pdf::loadView('eventos.pdf', ['evento' => $evento, 'salon' => Salon::actual()])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true) // Incluye solo las letras usadas: 20 KB en vez de 800
            ->download('presupuesto-'.Str::slug($evento->nombre).'.pdf');
    }
}
