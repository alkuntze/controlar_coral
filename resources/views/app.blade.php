<!DOCTYPE html>
{{-- A página pública de inscrição é sempre clara; o resto segue a escolha da pessoa. --}}
@php($publica = str_starts_with($page['component'] ?? '', 'inscricao/'))
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($publica) data-tema="claro" @endif @class(['dark' => ! $publica && ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system' && document.documentElement.dataset.tema !== 'claro') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <title inertia>{{ $page['props']['og']['titulo'] ?? config('app.name', 'Gestão de Coral') }}</title>
        @isset($page['props']['og'])
            {{-- Prévia do link no WhatsApp e nas redes sociais. --}}
            <meta name="description" content="{{ $page['props']['og']['descricao'] }}">
            <meta property="og:type" content="website">
            <meta property="og:locale" content="pt_BR">
            <meta property="og:title" content="{{ $page['props']['og']['titulo'] }}">
            <meta property="og:description" content="{{ $page['props']['og']['descricao'] }}">
            <meta property="og:url" content="{{ $page['props']['og']['url'] }}">
            @if ($page['props']['og']['imagem'])
                <meta property="og:image" content="{{ $page['props']['og']['imagem'] }}">
                <meta name="twitter:card" content="summary_large_image">
            @endif
        @endisset

        <link rel="icon" href="/favicon.ico?v={{ config('app.version') }}" sizes="any">
        <link rel="icon" href="/favicon.svg?v={{ config('app.version') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v={{ config('app.version') }}">
        <link rel="manifest" href="/manifest.json?v={{ config('app.version') }}">
        @unless ($publica)<meta name="theme-color" content="#4a3fd0">@endunless

        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
