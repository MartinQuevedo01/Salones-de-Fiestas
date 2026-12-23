<?php

namespace App\Models;

use App\Enums\Modalidad;
use Database\Factories\ServicioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    /** @use HasFactory<ServicioFactory> */
    use HasFactory;

    protected $table = 'servicios';

    protected $fillable = ['nombre', 'descripcion', 'modalidad', 'precio', 'activo'];

    protected $casts = [
        'modalidad' => Modalidad::class,
        'precio' => 'integer',
        'activo' => 'boolean',
    ];
}
