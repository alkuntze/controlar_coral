<?php

namespace App\Http\Requests\Inscricoes;

use App\Models\Inscricao;
use App\Support\Idade;
use App\Support\Telefone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/** Formulário público. Aceita só estes campos: coral, período e situação nunca vêm do navegador. */
class InscricaoRequest extends FormRequest
{
    private const TELEFONE = ['string', 'regex:/^55[1-9]{2}9?\d{8}$/'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $texto = fn (string $campo) => is_string($this->input($campo)) ? Str::squish($this->input($campo)) : null;

        $this->merge([
            'nome' => $texto('nome'),
            'email' => Str::lower($texto('email') ?? ''),
            'telefone' => Telefone::normalizar($texto('telefone')),
            'responsavel_nome' => $texto('responsavel_nome') ?: null,
            'responsavel_telefone' => Telefone::normalizar($texto('responsavel_telefone')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $responsavel = $this->menor() ? 'required' : 'exclude';

        return [
            'nome' => ['required', 'string', 'max:120', 'regex:/^\S+\s+\S+/u'],
            'telefone' => ['required', ...self::TELEFONE],
            'email' => ['required', 'email', 'max:190'],
            'data_nascimento' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'experiencia' => ['nullable', 'string', 'max:500'],
            'responsavel_nome' => [$responsavel, 'string', 'max:120'],
            'responsavel_telefone' => [$responsavel, ...self::TELEFONE],
            'consentimento' => ['accepted'],
        ];
    }

    private function menor(): bool
    {
        $data = $this->input('data_nascimento');

        if (! is_string($data) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || ! strtotime($data)) {
            return false;
        }

        return (Idade::calcular(Date::parse($data))['anos'] ?? Inscricao::MAIORIDADE) < Inscricao::MAIORIDADE;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'telefone' => 'WhatsApp',
            'data_nascimento' => 'data de nascimento',
            'experiencia' => 'experiência',
            'responsavel_nome' => 'nome do responsável',
            'responsavel_telefone' => 'WhatsApp do responsável',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nome.regex' => 'Escreva o nome e o sobrenome.',
            'telefone.regex' => 'Informe o WhatsApp com DDD, como (49) 99999-8888.',
            'responsavel_telefone.regex' => 'Informe o WhatsApp com DDD, como (49) 99999-8888.',
            'data_nascimento.date_format' => 'Informe uma data que exista, como 20/05/1990.',
            'consentimento.accepted' => 'Para se inscrever, é preciso autorizar o uso dos dados.',
        ];
    }
}
