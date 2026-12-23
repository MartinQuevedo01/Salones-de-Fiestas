<?php

namespace App\Enums;

enum Menu: string
{
    case Clasico = 'clasico';
    case Vegetariano = 'vegetariano';
    case Vegano = 'vegano';
    case SinTacc = 'sin_tacc';
    case Infantil = 'infantil';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Clasico => 'Clásico',
            self::Vegetariano => 'Vegetariano',
            self::Vegano => 'Vegano',
            self::SinTacc => 'Sin TACC',
            self::Infantil => 'Infantil',
        };
    }
}
