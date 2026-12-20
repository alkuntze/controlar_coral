@extends('impressao.layout')

@section('conteudo')
    <table>
        <thead>
            <tr><th>Nome</th><th>WhatsApp</th><th>Responsável</th><th>No grupo</th></tr>
        </thead>
        <tbody>
            @forelse ($novos as $i)
                <tr>
                    <td>{{ $i->coralista->nome }}</td>
                    <td class="num">{{ \App\Support\Telefone::formatar($i->coralista->telefone) }}</td>
                    <td>@if ($i->menor()){{ $i->responsavel_nome }} {{ \App\Support\Telefone::formatar($i->responsavel_telefone) }}@endif</td>
                    <td>{{ $i->no_grupo_em?->format('d/m/Y') ?? '☐' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Nenhuma inscrição aprovada neste ano.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
