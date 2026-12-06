<?php

namespace App\Http\Requests\Coralistas;

use App\Enums\SituacaoCoralista;
use App\Models\Coralista;
use App\Support\CoralAtual;
use App\Support\Telefone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CoralistaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $coralista = $this->route('coralista');

        return $coralista
            ? $this->user()->can('update', $coralista)
            : $this->user()->can('create', Coralista::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'telefone' => Telefone::normalizar($this->input('telefone')),
            'subnaipe_id' => $this->input('subnaipe_id') ?: null,
            'consentimento' => $this->boolean('consentimento'),
            'solista' => $this->boolean('solista'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telefone' => ['nullable', 'string', 'min:12', 'max:15'],
            'data_nascimento' => ['nullable', 'date', 'before:today'],
            'data_entrada' => ['required', 'date'],
            'naipe_id' => ['required', CoralAtual::existe('naipes')],
            'subnaipe_id' => [
                'nullable',
                Rule::exists('subnaipes', 'id')->where('naipe_id', $this->input('naipe_id')),
            ],
            // Só no cadastro; depois a situação muda pela página do coralista, com histórico.
            'situacao' => [$this->route('coralista') ? 'exclude' : 'required', Rule::enum(SituacaoCoralista::class)],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'consentimento' => ['boolean'],
            'solista' => ['boolean'],
            'foto' => ['nullable', 'image', 'max:2048'],
            'remover_foto' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'data_nascimento' => 'data de nascimento',
            'data_entrada' => 'data de entrada',
            'naipe_id' => 'naipe',
            'subnaipe_id' => 'subnaipe',
            'observacoes' => 'observações',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'subnaipe_id.exists' => 'O subnaipe escolhido não pertence a este naipe.',
            'telefone.min' => 'Informe o telefone com DDD.',
        ];
    }
}
