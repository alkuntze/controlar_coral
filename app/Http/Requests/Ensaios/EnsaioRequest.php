<?php

namespace App\Http\Requests\Ensaios;

use App\Models\Ensaio;
use Illuminate\Foundation\Http\FormRequest;

class EnsaioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ensaio = $this->route('ensaio');

        return $ensaio instanceof Ensaio
            ? $this->user()->can('update', $ensaio)
            : $this->user()->can('create', Ensaio::class);
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fim' => ['nullable', 'date_format:H:i', 'after:hora_inicio'],
            'local' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'hora_inicio' => 'início',
            'hora_fim' => 'término',
        ];
    }
}
