<?php

namespace App\Enums;

enum Rol: string
{
    case Duenio = 'duenio';
    case Recepcion = 'recepcion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Duenio => 'Dueño',
            self::Recepcion => 'Recepción',
        };
    }
}
