<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Los datos y las reglas del salón. Hay una sola fila. */
class Salon extends Model
{
    protected $table = 'salones';

    protected $fillable = [
        'nombre', 'direccion', 'telefono', 'email', 'capacidad',
        'minutos_entre_eventos', 'porcentaje_senia', 'dias_validez_presupuesto', 'alquiler_base',
    ];

    protected $casts = [
        'capacidad' => 'integer',
        'minutos_entre_eventos' => 'integer',
        'porcentaje_senia' => 'integer',
        'dias_validez_presupuesto' => 'integer',
        'alquiler_base' => 'integer',
    ];

    public static function actual(): self
    {
        return once(fn () => self::query()->first()
            ?? self::query()->create(['nombre' => 'Mi salón'])->refresh());
    }
}
