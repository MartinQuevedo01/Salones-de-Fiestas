<?php

namespace App\Models;

use App\Enums\EstadoEvento;
use App\Enums\TipoEvento;
use Database\Factories\EventoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evento extends Model
{
    /** @use HasFactory<EventoFactory> */
    use HasFactory;

    protected $table = 'eventos';

    protected $fillable = ['cliente_id', 'nombre', 'tipo', 'inicio', 'fin', 'invitados', 'alquiler', 'descuento', 'notas'];

    protected $attributes = ['estado' => 'consulta', 'descuento' => 0, 'alquiler' => 0];

    protected $casts = [
        'tipo' => TipoEvento::class,
        'estado' => EstadoEvento::class,
        'inicio' => 'datetime',
        'fin' => 'datetime',
        'invitados' => 'integer',
        'alquiler' => 'integer',
        'descuento' => 'integer',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function renglones(): HasMany
    {
        return $this->hasMany(Renglon::class)->orderBy('id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class)->orderBy('fecha')->orderBy('id');
    }

    public function mesas(): HasMany
    {
        return $this->hasMany(Mesa::class)->orderBy('id');
    }

    // La columna `invitados` es la cantidad contratada; esta relación, la lista de nombres
    public function listaInvitados(): HasMany
    {
        return $this->hasMany(Invitado::class)->orderBy('nombre');
    }

    /** Solo los eventos confirmados ocupan la fecha. */
    public function scopeConfirmados(Builder $consulta): void
    {
        $consulta->where('estado', EstadoEvento::Confirmado);
    }

    public function scopeVigentes(Builder $consulta): void
    {
        $consulta->where('estado', '!=', EstadoEvento::Cancelado);
    }

    // ---------- Cuenta ----------

    public function subtotal(): int
    {
        return $this->alquiler + $this->renglones->sum(fn (Renglon $renglon) => $renglon->importe($this->invitados));
    }

    public function total(): int
    {
        return max(0, $this->subtotal() - $this->descuento);
    }

    public function pagado(): int
    {
        return (int) $this->pagos->sum('importe');
    }

    public function saldo(): int
    {
        return $this->total() - $this->pagado();
    }

    /** Lo que hay que cobrar para reservar la fecha. */
    public function senia(): int
    {
        return (int) ceil($this->total() * Salon::actual()->porcentaje_senia / 100);
    }

    // ---------- Estado ----------

    public function confirmado(): bool
    {
        return $this->estado === EstadoEvento::Confirmado;
    }

    public function cancelado(): bool
    {
        return $this->estado === EstadoEvento::Cancelado;
    }

    public function realizado(): bool
    {
        return $this->confirmado() && $this->fin->isPast();
    }

    /** Clave y texto del estado que ve el usuario. "Realizado" no se guarda: sale de la fecha. */
    public function claveEstado(): string
    {
        return $this->realizado() ? 'realizado' : $this->estado->value;
    }

    public function textoEstado(): string
    {
        return $this->realizado() ? 'Realizado' : $this->estado->etiqueta();
    }
}
