<x-mail::message>
Olá, {{ $nome }}!

# {{ $aviso->titulo }}

{!! nl2br(e($aviso->corpo)) !!}

Abraço,<br>
{{ $aviso->coral?->nome ?? config('app.name') }}
</x-mail::message>
