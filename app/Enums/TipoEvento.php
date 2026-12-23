<?php

namespace App\Enums;

enum TipoEvento: string
{
    case Quince = 'quince';
    case Casamiento = 'casamiento';
    case Cumpleanios = 'cumpleanios';
    case Infantil = 'infantil';
    case Bautismo = 'bautismo';
    case Egresados = 'egresados';
    case Empresa = 'empresa';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Quince => 'Quince',
            self::Casamiento => 'Casamiento',
            self::Cumpleanios => 'Cumpleaños',
            self::Infantil => 'Infantil',
            self::Bautismo => 'Bautismo',
            self::Egresados => 'Egresados',
            self::Empresa => 'Empresa',
            self::Otro => 'Otro',
        };
    }
}
