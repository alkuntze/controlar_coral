@extends('impressao.layout')

@section('estilo')
    .dados { display: grid; grid-template-columns: repeat(2, 1fr); gap: 2px 16px; margin: 0; }
    .dados dt { font-weight: 600; }
    .dados div { display: flex; gap: 6px; }
    ol { margin: 0; padding-left: 22px; }
    ol li { margin: 2px 0; }
    .palco { table-layout: fixed; }
    .palco td { height: 15mm; text-align: center; vertical-align: middle; font-size: 9pt; line-height: 1.15; }
    .palco td.vazio { border-style: dashed; }
    .legenda { text-align: center; font-size: 8pt; letter-spacing: .08em; text-transform: uppercase; color: #666; margin: 4px 0; }
    .S { background: #ffe4e6; } .C, .A { background: #fef3c7; } .T { background: #e0f2fe; } .B { background: #d1fae5; }
    .palco-bloco { break-inside: avoid; }
@endsection

@section('conteudo')
    <dl class="dados">
        @if ($evento->horario_chegada)<div><dt>Chegada do coral:</dt><dd>{{ \App\Models\Ensaio::hora($evento->horario_chegada) }}</dd></div>@endif
        @if ($evento->local)<div><dt>Local:</dt><dd>{{ $evento->local }}</dd></div>@endif
        @if ($evento->traje)<div><dt>Traje:</dt><dd>{{ $evento->traje }}</dd></div>@endif
        @if ($evento->ocasiao)<div><dt>Ocasião:</dt><dd>{{ $evento->ocasiao->nome }}</dd></div>@endif
    </dl>
    @if ($evento->observacoes)<p style="white-space: pre-line">{{ $evento->observacoes }}</p>@endif

    <h2>Setlist</h2>
    @if ($setlist->isEmpty())
        <p class="muted">Sem músicas.</p>
    @else
        <ol>
            @foreach ($setlist as $item)
                <li><strong>{{ $item['titulo'] }}</strong>@if ($item['autoria']) <span class="muted">– {{ $item['autoria'] }}</span>@endif
                    @if ($item['observacao'])<br><em>{{ $item['observacao'] }}</em>@endif
                    @if ($item['solistas'])<br>Solistas: {{ implode(', ', $item['solistas']) }}@endif</li>
            @endforeach
        </ol>
    @endif

    <h2>Escala ({{ $cantam->flatten()->count() }})</h2>
    @if ($cantam->isEmpty())
        <p class="muted">Ninguém escalado.</p>
    @else
        <table>
            <thead><tr><th style="width: 22%">Naipe</th><th>Coralistas</th></tr></thead>
            <tbody>
                @foreach ($cantam as $naipe => $lista)
                    <tr>
                        <td>{{ $naipe }} ({{ $lista->count() }})</td>
                        <td>
                            @foreach ($lista as $e){{ $e->coralista->nome }}@if ($e->confirmacao->value === 'pendente')*@endif{{ $loop->last ? '' : ', ' }}@endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($cantam->flatten()->contains(fn ($e) => $e->confirmacao->value === 'pendente'))
            <p class="muted">* presença ainda a confirmar.</p>
        @endif
        @if ($naoVao->isNotEmpty())
            <p class="muted">Não vão: {{ $naoVao->map(fn ($e) => $e->coralista->nome)->join(', ') }}.</p>
        @endif
    @endif

    @if ($palco)
        <div class="palco-bloco">
            <h2>Mapa do palco</h2>
            <p class="legenda">Fundo do palco</p>
            <table class="palco">
                @for ($f = $palco['fileiras']; $f >= 1; $f--)
                    <tr>
                        @for ($c = 1; $c <= $palco['colunas']; $c++)
                            @php($pessoa = $palco['lugares']["{$f}-{$c}"] ?? null)
                            @if ($pessoa)
                                <td class="{{ $pessoa->naipe->sigla }}">{{ $pessoa->nome }}<br><span class="muted">{{ $pessoa->subnaipe?->nome ?? $pessoa->naipe->sigla }}</span></td>
                            @else
                                <td class="vazio"></td>
                            @endif
                        @endfor
                    </tr>
                @endfor
            </table>
            <p class="legenda">Frente · público</p>
        </div>
    @endif
@endsection
