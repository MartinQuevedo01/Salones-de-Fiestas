<?php

namespace App\Support;

/** Importes en pesos enteros: lectura de lo que escribe el usuario y presentación. */
class Pesos
{
    public const MAXIMO = 999_999_999;

    /** Acepta 1800000, 1.800.000 y $ 1.800.000. Devuelve null si no es un importe. */
    public static function leer(mixed $texto): ?int
    {
        $limpio = preg_replace('/[\s$]/u', '', (string) $texto);

        if (! preg_match('/^([0-9]{1,9}|[0-9]{1,3}(\.[0-9]{3})+)$/', $limpio)) {
            return null;
        }

        $importe = (int) str_replace('.', '', $limpio);

        return $importe <= self::MAXIMO ? $importe : null;
    }

    public static function mostrar(int $importe): string
    {
        return ($importe < 0 ? '-' : '').'$'.self::numero(abs($importe));
    }

    public static function numero(int $importe): string
    {
        return number_format($importe, 0, ',', '.');
    }
}
