<?php

namespace App\Http\Requests\Usuarios;

use App\Http\Controllers\UsuarioController;
use App\Models\PerfilAcesso;
use App\Models\User;
use App\Support\CoralAtual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Usuário do coral atual. No cadastro, e-mail de conta que já existe só cria o vínculo
 * (nome e senha são ignorados). Na edição, nome, e-mail e senha só valem se a conta é só deste coral.
 */
class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->route('usuario');

        return $usuario
            ? $this->user()->can('update', $usuario)
            : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ativo' => $this->boolean('ativo'),
            'coralista_id' => $this->input('coralista_id') ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User|null $usuario */
        $usuario = $this->route('usuario');
        $coralId = CoralAtual::exigirId();

        // Conta: no cadastro, só exigida se o e-mail é novo; na edição, só se a conta é editável aqui.
        $contaNova = ! $usuario && ! User::where('email', $this->input('email'))->exists();
        $editaConta = $usuario && UsuarioController::editaConta($usuario, $this->user());

        $vinculoId = $usuario?->vinculos()->where('coral_id', $coralId)->value('id');

        return [
            'name' => [Rule::requiredIf($contaNova || $editaConta), 'nullable', 'string', 'max:255'],
            'email' => array_filter([
                Rule::requiredIf(! $usuario || $editaConta), 'nullable', 'string', 'email', 'max:255',
                $usuario ? Rule::unique('users')->ignore($usuario) : null,
            ]),
            'perfil_id' => ['required', 'integer', CoralAtual::existe('perfis')],
            'coralista_id' => [
                'nullable', 'integer', CoralAtual::existe('coralistas'),
                Rule::unique('coral_usuarios')->where('coral_id', $coralId)->ignore($vinculoId),
            ],
            'ativo' => ['boolean'],
            'password' => [Rule::requiredIf($contaNova), 'nullable', 'string', Password::default(), 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'perfil_id' => 'perfil',
            'coralista_id' => 'coralista',
            'password' => 'senha',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'coralista_id.unique' => 'Este coralista já está ligado a outro usuário deste coral.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $perfil = PerfilAcesso::doCoralAtual()->find($this->input('perfil_id'));

                if ($perfil?->so_proprio_naipe && ! $this->input('coralista_id')) {
                    $validator->errors()->add('coralista_id', "O perfil {$perfil->nome} vale só para o naipe que o coralista lidera: escolha o coralista.");
                }
            },
        ];
    }
}
