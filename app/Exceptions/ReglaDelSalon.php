<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\RedirectResponse;

/** Una operación que las reglas del salón no permiten. Vuelve al formulario con el motivo. */
class ReglaDelSalon extends DomainException
{
    public function report(): bool
    {
        return false; // Es un aviso para el usuario, no un error del sistema
    }

    public function render(): RedirectResponse
    {
        return back()->withInput()->withErrors(['regla' => $this->getMessage()]);
    }
}
