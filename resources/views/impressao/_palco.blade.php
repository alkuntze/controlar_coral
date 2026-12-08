{{-- Grade do mapa do palco (folha do evento e folha só do palco). Espera $palco = [fileiras, colunas, lugares]. --}}
<style>
    .palco { table-layout: fixed; }
    .palco td { height: 15mm; text-align: center; vertical-align: middle; font-size: 9pt; line-height: 1.15; }
    .palco td.vazio { border-style: dashed; }
    .legenda { text-align: center; font-size: 8pt; letter-spacing: .08em; text-transform: uppercase; color: #666; margin: 4px 0; }
    .S { background: #ffe4e6; } .C, .A { background: #fef3c7; } .T { background: #e0f2fe; } .B { background: #d1fae5; }
</style>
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
