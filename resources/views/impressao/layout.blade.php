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
        header { border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 16px; position: relative; }
        header .coral, header h1, header .sub { padding-right: 46px; }
        header .marca { position: absolute; top: 0; right: 0; width: 38px; height: 38px; }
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
            {{-- Regente (símbolo do Gestão de Coral) em preto, discreto; o nome do coral segue como destaque. --}}
            <svg class="marca" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" aria-hidden="true"><defs><clipPath id="gb"><rect x="-4" y="-4" width="72" height="68"/></clipPath><mask id="gm0" maskUnits="userSpaceOnUse" x="-100" y="-100" width="264" height="264"><rect x="-100" y="-100" width="264" height="264" fill="#fff"/><g transform="translate(25 39) rotate(0) scale(0.8)" fill="#000" stroke="#000" stroke-width="2.8" stroke-linejoin="round"><path d="M-3.8 10L-3.8 12C-3.8 14.5 -10 14.5 -16 16.5C-24 18.5 -30 23 -30 32L-30 60L30 60L30 32C30 23 24 18.5 16 16.5C10 14.5 3.8 14.5 3.8 12L3.8 10Z"/><ellipse cx="0" cy="0" rx="10.2" ry="11.4"/><ellipse cx="-10.2" cy="3" rx="2.4" ry="3.6"/><ellipse cx="10.2" cy="3" rx="2.4" ry="3.6"/></g><g transform="translate(0 0) rotate(0) scale(1)" fill="#000" stroke="#000" stroke-width="2.2" stroke-linejoin="round"><path d="M48 61.5L56.1 50.7A4.1 4.1 0 0 0 49.9 45.3L40.4 54.9A5.0 5.0 0 0 0 48 61.5Z"/><path d="M57.1 47.6L54.7 32.2A3.2 3.2 0 0 0 48.3 32.8L48.9 48.4A4.1 4.1 0 0 0 57.1 47.6Z"/><ellipse cx="52" cy="28.5" rx="4.90" ry="5.90"/><path d="M52.8 26.5L59.2 5.0" stroke-width="4.80" stroke-linecap="round"/></g></mask><mask id="gm1" maskUnits="userSpaceOnUse" x="-100" y="-100" width="264" height="264"><rect x="-100" y="-100" width="264" height="264" fill="#fff"/><g transform="translate(0 0) rotate(0) scale(1)" fill="#000" stroke="#000" stroke-width="2.2" stroke-linejoin="round"><path d="M48 61.5L56.1 50.7A4.1 4.1 0 0 0 49.9 45.3L40.4 54.9A5.0 5.0 0 0 0 48 61.5Z"/><path d="M57.1 47.6L54.7 32.2A3.2 3.2 0 0 0 48.3 32.8L48.9 48.4A4.1 4.1 0 0 0 57.1 47.6Z"/><ellipse cx="52" cy="28.5" rx="4.90" ry="5.90"/><path d="M52.8 26.5L59.2 5.0" stroke-width="4.80" stroke-linecap="round"/></g></mask><mask id="gm2" maskUnits="userSpaceOnUse" x="-100" y="-100" width="264" height="264"><rect x="-100" y="-100" width="264" height="264" fill="#fff"/></mask></defs><g clip-path="url(#gb)"><g mask="url(#gm0)"><g transform="translate(0 0) rotate(0) scale(1)"><path d="M4 66V43A40 40 0 0 1 32 4.8A40 40 0 0 1 60 43V66" fill="#9a9a9a"/></g></g><g mask="url(#gm1)"><g transform="translate(25 39) rotate(0) scale(0.8)"><g fill="#000000"><path d="M-3.8 10L-3.8 12C-3.8 14.5 -10 14.5 -16 16.5C-24 18.5 -30 23 -30 32L-30 60L30 60L30 32C30 23 24 18.5 16 16.5C10 14.5 3.8 14.5 3.8 12L3.8 10Z"/><ellipse cx="0" cy="0" rx="10.2" ry="11.4"/><ellipse cx="-10.2" cy="3" rx="2.4" ry="3.6"/><ellipse cx="10.2" cy="3" rx="2.4" ry="3.6"/></g></g></g><g mask="url(#gm2)"><g transform="translate(0 0) rotate(0) scale(1)"><path fill="#000000" d="M48 61.5L56.1 50.7A4.1 4.1 0 0 0 49.9 45.3L40.4 54.9A5.0 5.0 0 0 0 48 61.5Z"/><path fill="#000000" d="M57.1 47.6L54.7 32.2A3.2 3.2 0 0 0 48.3 32.8L48.9 48.4A4.1 4.1 0 0 0 57.1 47.6Z"/><ellipse cx="52" cy="28.5" rx="4.90" ry="5.90" fill="#000000"/><path d="M52.8 26.5L59.2 5.0" stroke="#000000" stroke-width="4.80" stroke-linecap="round" fill="none"/></g></g></g></svg>
            <div class="coral">{{ \App\Support\CoralAtual::coral()?->nome ?? config('app.name') }}</div>
            <h1>{{ $titulo }}</h1>
            @isset($subtitulo)<div class="sub">{{ $subtitulo }}</div>@endisset
        </header>

        @yield('conteudo')

        <p class="rodape">Gerado em {{ now()->format('d/m/Y H:i') }}. Contém dados pessoais: uso restrito à organização do coral (LGPD).</p>
    </main>
</body>
</html>
