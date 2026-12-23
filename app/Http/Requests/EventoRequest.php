<?php

namespace App\Http\Requests;

use App\Enums\TipoEvento;
use App\Models\Salon;
use App\Support\Pesos;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cliente_id' => ['nullable', 'required_without:cliente_nombre', Rule::exists('clientes', 'id')],
            'cliente_nombre' => ['nullable', 'required_without:cliente_id', 'string', 'max:120'],
            'cliente_telefono' => ['nullable', 'string', 'max:40'],
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', Rule::enum(TipoEvento::class)],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'desde' => ['required', 'date_format:H:i'],
            'hasta' => ['required', 'date_format:H:i', 'different:desde'],
            'invitados' => ['required', 'integer', 'min:1', 'max:'.Salon::actual()->capacidad],
            'alquiler' => ['required', 'pesos'],
            'descuento' => ['nullable', 'pesos'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_id.required_without' => 'Elegí un cliente o cargá uno nuevo.',
            'cliente_nombre.required_without' => 'Elegí un cliente o cargá uno nuevo.',
            'invitados.max' => 'El salón tiene lugar para :max personas.',
            'hasta.different' => 'El evento tiene que terminar a otra hora.',
        ];
    }

    /** Los datos listos para guardar en el evento, sin el cliente. */
    public function datosDelEvento(): array
    {
        $inicio = CarbonImmutable::createFromFormat('!Y-m-d H:i', $this->input('fecha').' '.$this->input('desde'));
        $fin = CarbonImmutable::createFromFormat('!Y-m-d H:i', $this->input('fecha').' '.$this->input('hasta'));

        return [
            'nombre' => $this->input('nombre'),
            'tipo' => $this->input('tipo'),
            'inicio' => $inicio,
            // Si termina "antes" de empezar, es que sigue después de medianoche
            'fin' => $fin->lessThan($inicio) ? $fin->addDay() : $fin,
            'invitados' => $this->integer('invitados'),
            'alquiler' => Pesos::leer($this->input('alquiler')),
            'descuento' => Pesos::leer($this->input('descuento')) ?? 0,
            'notas' => $this->input('notas'),
        ];
    }
}
