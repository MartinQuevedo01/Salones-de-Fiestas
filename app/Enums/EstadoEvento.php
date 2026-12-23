<?php

namespace App\Enums;

enum EstadoEvento: string
{
    case Consulta = 'consulta';
    case Presupuestado = 'presupuestado';
    case Confirmado = 'confirmado';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Consulta => 'Consulta',
            self::Presupuestado => 'Presupuestado',
            self::Confirmado => 'Confirmado',
            self::Cancelado => 'Cancelado',
        };
    }
}
