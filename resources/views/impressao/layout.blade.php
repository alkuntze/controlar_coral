<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $titulo }} – {{ \App\Support\CoralAtual::coral()?->nome ?? config('app.name') }}</title>
    <style>
        @page { size: A4; margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 11pt/1.4 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #111; background: #fff;
               -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        main { max-width: 190mm; margin: 0 auto; padding: 16px; }
        header { border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 16px; }
        header .coral { font-size: 9pt; text-transform: uppercase; letter-spacing: .08em; color: #555; }
        h1 { font-size: 18pt; margin: 2px 0; }
        h2 { font-size: 12pt; margin: 18px 0 6px; break-after: avoid; }
        .sub { color: #444; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #bbb; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f0f0f0; font-weight: 600; }
        tr { break-inside: avoid; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .muted { color: #666; }
        .rodape { margin-top: 20px; font-size: 8pt; color: #777; }
        .barra { position: sticky; top: 0; display: flex; gap: 8px; justify-content: flex-end; padding: 10px 16px;
                 background: #f6f6f6; border-bottom: 1px solid #ddd; }
        .barra button { font: inherit; padding: 8px 14px; border-radius: 6px; border: 1px solid #111; cursor: pointer; background: #fff; }
        .barra button.principal { background: #111; color: #fff; }
        @media print { .barra { display: none; } main { padding: 0; max-width: none; } }
        @yield('estilo')
    </style>
</head>
<body>
    <div class="barra">
        <button type="button" onclick="history.length > 1 ? history.back() : window.close()">Voltar</button>
        <button type="button" class="principal" onclick="window.print()">Imprimir ou salvar em PDF</button>
    </div>
    <main>
        <header>
            <div class="coral">{{ \App\Support\CoralAtual::coral()?->nome ?? config('app.name') }}</div>
            <h1>{{ $titulo }}</h1>
            @isset($subtitulo)<div class="sub">{{ $subtitulo }}</div>@endisset
        </header>

        @yield('conteudo')

        <p class="rodape">Gerado em {{ now()->format('d/m/Y H:i') }}. Contém dados pessoais: uso restrito à organização do coral (LGPD).</p>
    </main>
</body>
</html>
