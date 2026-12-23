<?php

namespace App\Acciones;

use App\Exceptions\ReglaDelSalon;
use App\Models\Evento;
use App\Models\Pago;
use App\Support\Pesos;

/** Pagos y saldo de un evento. */
class Cuenta
{
    public function __construct(private Agenda $agenda) {}

    /**
     * Registra un pago. Cuando lo cobrado llega a la seña, la fecha queda confirmada;
     * si otro evento ya la ocupó, no se registra nada.
     *
     * @param  array{fecha: string, importe: int, medio: string, detalle?: ?string, user_id?: ?int}  $datos
     */
    public function registrarPago(Evento $evento, array $datos): Pago
    {
        return $this->agenda->enTurno(function () use ($evento, $datos) {
            $evento->refresh()->load('renglones', 'pagos');
            $this->asegurarAbierto($evento);

            if ($evento->total() === 0) {
                throw new ReglaDelSalon('Armá el presupuesto antes de registrar un pago.');
            }

            if ($datos['importe'] > $evento->saldo()) {
                throw new ReglaDelSalon($evento->saldo() > 0
                    ? 'El pago supera el saldo, que es de '.Pesos::mostrar($evento->saldo()).'.'
                    : 'El evento ya está pago.');
            }

            $pago = $evento->pagos()->create($datos);
            $evento->load('pagos');

            if (! $evento->confirmado() && $evento->pagado() >= $evento->senia()) {
                $this->agenda->confirmar($evento);
            }

            return $pago;
        });
    }

    /** El total no puede quedar por debajo de lo que el cliente ya pagó. */
    public function asegurarTotalCubierto(Evento $evento): void
    {
        $evento->load('renglones', 'pagos');

        if ($evento->saldo() < 0) {
            throw new ReglaDelSalon(sprintf(
                'Con ese cambio el total sería %s, menos de lo que ya se cobró (%s).',
                Pesos::mostrar($evento->total()),
                Pesos::mostrar($evento->pagado()),
            ));
        }
    }

    public function asegurarAbierto(Evento $evento): void
    {
        if ($evento->cancelado()) {
            throw new ReglaDelSalon('El evento está cancelado. Reabrilo para hacer cambios.');
        }
    }
}
