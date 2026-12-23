<?php

namespace App\Enums;

enum MedioPago: string
{
    case Transferencia = 'transferencia';
    case Efectivo = 'efectivo';
    case MercadoPago = 'mercado_pago';
    case Tarjeta = 'tarjeta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Transferencia => 'Transferencia',
            self::Efectivo => 'Efectivo',
            self::MercadoPago => 'Mercado Pago',
            self::Tarjeta => 'Tarjeta',
        };
    }
}
