@extends('impressao.layout')

@section('conteudo')
    @forelse ($porNaipe as $grupo)
        <h2>{{ $grupo['naipe']->nome }} ({{ $grupo['coralistas']->count() }})</h2>
        <table>
            <thead>
                <tr><th>Nome</th><th>Subnaipe</th><th>WhatsApp</th><th>E-mail</th><th>Nascimento</th><th>Idade</th></tr>
            </thead>
            <tbody>
                @foreach ($grupo['coralistas'] as $c)
                    <tr>
                        <td>{{ $c->nome }}@if ($c->situacao->value !== 'ativo') <span class="muted">({{ $c->situacao->label() }})</span>@endif</td>
                        <td>{{ $c->subnaipe?->nome }}</td>
                        <td class="num">{{ \App\Support\Telefone::formatar($c->telefone) }}</td>
                        <td>{{ $c->email }}</td>
                        <td class="num">{{ $c->data_nascimento?->format('d/m') }}</td>
                        <td>{{ \App\Support\Idade::formatar($c->data_nascimento) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="muted">Nenhum coralista com esses filtros.</p>
    @endforelse
@endsection
