<?php

namespace App\Http\Requests\Usuarios;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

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

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($usuario)],
            'perfil' => ['required', Rule::enum(Perfil::class)],
            'coralista_id' => [
                Rule::requiredIf($this->input('perfil') === Perfil::ChefeNaipe->value),
                'nullable', 'exists:coralistas,id', Rule::unique('users')->ignore($usuario)],
            'ativo' => ['boolean'],
            'password' => [$usuario ? 'nullable' : 'required', 'string', Password::default(), 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'perfil' => 'perfil',
            'coralista_id' => 'coralista',
            'password' => 'senha',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'coralista_id.required' => 'O chefe de naipe precisa estar ligado ao coralista que lidera o naipe.',
            'coralista_id.unique' => 'Este coralista já está ligado a outro usuário.',
        ];
    }

    /** Regras do administrador master, com mensagem amigável (o model também barra). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User|null $usuario */
                $usuario = $this->route('usuario');

                // Novo chefe de naipe nasce na ficha do coralista líder, não aqui.
                if ($this->input('perfil') === Perfil::ChefeNaipe->value && ! $usuario?->isChefeNaipe()) {
                    $validator->errors()->add('perfil', 'Para dar acesso a um líder de naipe, use a ficha do coralista.');
                }

                if (! $usuario?->isMaster()) {
                    return;
                }

                if ($this->input('perfil') !== Perfil::Admin->value) {
                    $validator->errors()->add('perfil', 'O administrador master não pode mudar de perfil.');
                }

                if (! $this->boolean('ativo')) {
                    $validator->errors()->add('ativo', 'O administrador master não pode ser desativado.');
                }
            },
        ];
    }
}
