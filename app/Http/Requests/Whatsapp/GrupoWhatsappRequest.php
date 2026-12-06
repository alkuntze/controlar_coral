<?php

namespace App\Http\Requests\Whatsapp;

use App\Models\GrupoWhatsapp;
use App\Support\CoralAtual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GrupoWhatsappRequest extends FormRequest
{
    public function authorize(): bool
    {
        $grupo = $this->route('grupo');

        return $grupo instanceof GrupoWhatsapp
            ? $this->user()->can('update', $grupo)
            : $this->user()->can('create', GrupoWhatsapp::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ativo' => $this->boolean('ativo'),
            'link_convite' => trim((string) $this->input('link_convite')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:80', Rule::unique('grupos_whatsapp')->where('coral_id', CoralAtual::exigirId())->ignore($this->route('grupo'))],
            'descricao' => ['nullable', 'string', 'max:255'],
            'link_convite' => ['required', 'string', 'max:255', 'regex:#^https://chat\.whatsapp\.com/[A-Za-z0-9]{10,}/?(\?.*)?$#'],
            'ativo' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['link_convite' => 'link do grupo', 'descricao' => 'descrição'];
    }

    public function messages(): array
    {
        return [
            'nome.unique' => 'Já existe um grupo com este nome.',
            'link_convite.regex' => 'Cole o link de convite do grupo, no formato https://chat.whatsapp.com/…',
        ];
    }
}
