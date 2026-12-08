@extends('impressao.layout')

@section('estilo')
    @page { size: A4 landscape; }
    main { max-width: 277mm; }
@endsection

@section('conteudo')
    @if ($palco)
        @include('impressao._palco')
    @else
        <p class="muted">O mapa do palco deste evento ainda não foi montado.</p>
    @endif

    @if ($naoVao->isNotEmpty())
        <p class="muted">Não vão: {{ $naoVao->map(fn ($e) => $e->coralista->nome)->join(', ') }}.</p>
    @endif
@endsection
