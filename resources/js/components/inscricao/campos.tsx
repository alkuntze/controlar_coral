import { useState } from 'react';
import DataInput from '@/components/data-input';
import InputError from '@/components/input-error';
import TermoInscricao from '@/components/inscricao/termo';
import TelefoneInput from '@/components/telefone-input';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { calcularIdade, hojeIso } from '@/lib/idade';

/** Campos do formulário público. Também aparecem na pré-visualização do sistema. */
export default function CamposInscricao({
    coral,
    maioridade,
    errors,
    processing,
}: {
    coral: string;
    maioridade: number;
    errors: Record<string, string>;
    processing: boolean;
}) {
    const [nascimento, setNascimento] = useState<string | null>(null);
    const idade = nascimento ? calcularIdade(nascimento, hojeIso()) : null;
    const menor = idade !== null && idade.anos < maioridade;

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="nome">Nome completo</Label>
                <Input
                    id="nome"
                    name="nome"
                    required
                    maxLength={120}
                    autoComplete="name"
                />
                <InputError message={errors.nome} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="data_nascimento">Data de nascimento</Label>
                <DataInput
                    id="data_nascimento"
                    name="data_nascimento"
                    required
                    onDataChange={setNascimento}
                />
                <InputError message={errors.data_nascimento} />
            </div>

            {menor && (
                <fieldset className="space-y-5 border-l-4 border-[var(--cor)] pl-4">
                    <legend className="sr-only">Responsável</legend>
                    <p>
                        Como você tem menos de {maioridade} anos, precisamos
                        falar com o seu responsável.
                    </p>
                    <div className="grid gap-2">
                        <Label htmlFor="responsavel_nome">
                            Nome do responsável
                        </Label>
                        <Input
                            id="responsavel_nome"
                            name="responsavel_nome"
                            required
                            maxLength={120}
                            autoComplete="off"
                        />
                        <InputError message={errors.responsavel_nome} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="responsavel_telefone">
                            WhatsApp do responsável
                        </Label>
                        <TelefoneInput
                            id="responsavel_telefone"
                            name="responsavel_telefone"
                            required
                        />
                        <InputError message={errors.responsavel_telefone} />
                    </div>
                </fieldset>
            )}

            <div className="grid gap-2">
                <Label htmlFor="telefone">WhatsApp</Label>
                <TelefoneInput id="telefone" name="telefone" required />
                <InputError message={errors.telefone} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="email">E-mail</Label>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    required
                    maxLength={190}
                    autoComplete="email"
                />
                <InputError message={errors.email} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="experiencia">
                    Já cantou em coral ou estudou música?
                </Label>
                <textarea
                    id="experiencia"
                    name="experiencia"
                    rows={3}
                    maxLength={500}
                    className="w-full rounded-md border py-3"
                    aria-describedby="experiencia-ajuda"
                />
                <p
                    id="experiencia-ajuda"
                    className="text-base text-[var(--tinta-suave)]"
                >
                    Opcional. Quem nunca cantou também pode participar, e a sua
                    voz será descoberta com o regente nos primeiros encontros.
                </p>
                <InputError message={errors.experiencia} />
            </div>

            <div className="grid gap-2">
                <div className="flex items-start gap-3">
                    <Checkbox
                        id="consentimento"
                        name="consentimento"
                        value="1"
                        required
                        className="mt-0.5 size-6"
                    />
                    <Label
                        htmlFor="consentimento"
                        className="block font-normal"
                    >
                        {menor
                            ? `Sou responsável por esta pessoa e autorizo o uso dos dados pelo ${coral}.`
                            : `Autorizo o ${coral} a usar os meus dados para esta inscrição.`}
                    </Label>
                </div>
                <InputError message={errors.consentimento} />
                <TermoInscricao coral={coral} />
            </div>

            <button className="inscricao-botao" disabled={processing}>
                {processing ? 'Enviando…' : 'Enviar inscrição'}
            </button>
        </>
    );
}
