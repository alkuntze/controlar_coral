@extends('impressao.layout')

@section('conteudo')
    <p>{{ $realizados }} {{ $origem === 'eventos' ? 'evento(s)' : 'ensaio(s)' }} com chamada no período. Atraso conta como presença no %.@if ($origem === 'eventos') Só conta quem estava na escala.@endif</p>

    <h2>Por naipe</h2>
    <table>
        <thead>
            <tr><th>Naipe</th><th class="num">Chamadas</th><th class="num">Presenças</th><th class="num">Atrasos</th><th class="num">Faltas</th><th class="num">Justificadas</th><th class="num">%</th></tr>
        </thead>
        <tbody>
            @forelse ($porNaipe as $l)
                <tr>
                    <td>{{ $l['naipe'] }}</td>
                    <td class="num">{{ $l['total'] }}</td>
                    <td class="num">{{ $l['presentes'] }}</td>
                    <td class="num">{{ $l['atrasos'] }}</td>
                    <td class="num">{{ $l['faltas'] }}</td>
                    <td class="num">{{ $l['justificadas'] }}</td>
                    <td class="num"><strong>{{ number_format($l['percentual'], 1, ',', '') }}%</strong></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Nenhuma chamada no período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Por coralista (do menor para o maior %)</h2>
    <table>
        <thead>
            <tr><th>Coralista</th><th>Naipe</th><th class="num">Chamadas</th><th class="num">Presenças</th><th class="num">Atrasos</th><th class="num">Faltas</th><th class="num">Justificadas</th><th class="num">%</th></tr>
        </thead>
        <tbody>
            @forelse ($porCoralista as $l)
                <tr>
                    <td>{{ $l['nome'] }}</td>
                    <td>{{ $l['naipe'] }}</td>
                    <td class="num">{{ $l['total'] }}</td>
                    <td class="num">{{ $l['presentes'] }}</td>
                    <td class="num">{{ $l['atrasos'] }}</td>
                    <td class="num">{{ $l['faltas'] }}</td>
                    <td class="num">{{ $l['justificadas'] }}</td>
                    <td class="num"><strong>{{ number_format($l['percentual'], 1, ',', '') }}%</strong></td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">Nenhuma chamada no período.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
