<?php

namespace App\Http\Requests\Repertorio;

use App\Enums\StatusObra;
use App\Models\Obra;
use App\Support\CoralAtual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObraRequest extends FormRequest
{
    public function authorize(): bool
    {
        $obra = $this->route('obra');

        return $obra instanceof Obra
            ? $this->user()->can('update', $obra)
            : $this->user()->can('create', Obra::class);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:200'],
            'compositor' => ['nullable', 'string', 'max:120'],
            'arranjador' => ['nullable', 'string', 'max:120'],
            'formacao' => ['nullable', 'string', 'max:40'],
            'idioma' => ['nullable', 'string', 'max:40'],
            'status' => ['required', Rule::enum(StatusObra::class)],
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'ocasioes' => ['array'],
            'ocasioes.*' => ['integer', CoralAtual::existe('ocasioes')],
        ];
    }

    public function attributes(): array
    {
        return ['titulo' => 'título', 'formacao' => 'formação', 'observacoes' => 'observações', 'ocasioes' => 'ocasiões'];
    }
}
