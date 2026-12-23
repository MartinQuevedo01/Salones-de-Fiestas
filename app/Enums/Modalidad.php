<?php

namespace App\Enums;

enum Modalidad: string
{
    case Fijo = 'fijo';
    case PorPersona = 'por_persona';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Fijo => 'Precio fijo',
            self::PorPersona => 'Por invitado',
        };
    }
}
