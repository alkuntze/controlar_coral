<?php

namespace App\Http\Requests\Eventos;

use App\Enums\TipoEvento;
use App\Models\Evento;
use App\Support\CoralAtual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $evento = $this->route('evento');

        return $evento instanceof Evento
            ? $this->user()->can('update', $evento)
            : $this->user()->can('create', Evento::class);
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoEvento::class)],
            'titulo' => ['required', 'string', 'max:255'],
            'data' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'horario_chegada' => ['nullable', 'date_format:H:i', 'before_or_equal:hora_inicio'],
            'local' => ['nullable', 'string', 'max:255'],
            'traje' => ['nullable', 'string', 'max:255'],
            'ocasiao_id' => ['nullable', 'integer', CoralAtual::existe('ocasioes')],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tipo' => 'tipo',
            'hora_inicio' => 'horário',
            'horario_chegada' => 'chegada',
            'ocasiao_id' => 'ocasião',
        ];
    }

    public function messages(): array
    {
        return [
            'horario_chegada.before_or_equal' => 'A chegada deve ser antes do início (ou no mesmo horário).',
        ];
    }
}
