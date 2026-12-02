<?php

namespace App\Http\Requests\Avisos;

use App\Models\Aviso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AvisoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $aviso = $this->route('aviso');

        return $aviso instanceof Aviso
            ? $this->user()->can('update', $aviso)
            : $this->user()->can('create', Aviso::class);
    }

    /** O líder de naipe só escreve para o próprio naipe: o público é fixado aqui. */
    protected function prepareForValidation(): void
    {
        $naipe = $this->user()->isChefeNaipe() ? $this->user()->naipeLideradoId() : null;

        if ($naipe !== null) {
            $this->merge(['para_todos' => '0', 'naipes' => [$naipe]]);
        }
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:5000'],
            'para_todos' => ['required', 'boolean'],
            'naipes' => ['exclude_if:para_todos,1', 'exclude_if:para_todos,true', 'required', 'array', 'min:1'],
            'naipes.*' => ['integer', Rule::exists('naipes', 'id')],
        ];
    }

    public function attributes(): array
    {
        return [
            'corpo' => 'mensagem',
            'para_todos' => 'para quem',
        ];
    }

    public function messages(): array
    {
        return [
            'naipes.required' => 'Escolha pelo menos um naipe.',
            'naipes.min' => 'Escolha pelo menos um naipe.',
        ];
    }
}
