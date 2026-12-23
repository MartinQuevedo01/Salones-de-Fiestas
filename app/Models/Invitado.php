<?php

namespace App\Models;

use App\Enums\Asistencia;
use App\Enums\Menu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitado extends Model
{
    protected $table = 'invitados';

    protected $fillable = ['nombre', 'asistencia', 'menu', 'mesa_id'];

    protected $attributes = ['asistencia' => 'pendiente', 'menu' => 'clasico'];

    protected $casts = [
        'asistencia' => Asistencia::class,
        'menu' => Menu::class,
    ];

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }
}
