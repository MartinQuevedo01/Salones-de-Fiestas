<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mesa extends Model
{
    protected $table = 'mesas';

    protected $fillable = ['nombre', 'lugares'];

    protected $casts = ['lugares' => 'integer'];

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function invitados(): HasMany
    {
        return $this->hasMany(Invitado::class)->orderBy('nombre');
    }
}
