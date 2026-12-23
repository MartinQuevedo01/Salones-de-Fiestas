<?php

namespace App\Models;

use App\Enums\Modalidad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un servicio dentro del presupuesto de un evento. */
class Renglon extends Model
{
    protected $table = 'renglones';

    protected $fillable = ['servicio_id', 'nombre', 'modalidad', 'precio', 'cantidad'];

    protected $casts = [
        'modalidad' => Modalidad::class,
        'precio' => 'integer',
        'cantidad' => 'integer',
    ];

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    /** Los servicios por invitado siguen la cantidad de invitados del evento. */
    public function unidades(int $invitados): int
    {
        return $this->modalidad === Modalidad::PorPersona ? $invitados : $this->cantidad;
    }

    public function importe(int $invitados): int
    {
        return $this->precio * $this->unidades($invitados);
    }
}
