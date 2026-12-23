<?php

namespace App\Enums;

enum Asistencia: string
{
    case Pendiente = 'pendiente';
    case Confirmado = 'confirmado';
    case NoAsiste = 'no_asiste';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Sin responder',
            self::Confirmado => 'Va',
            self::NoAsiste => 'No va',
        };
    }
}
