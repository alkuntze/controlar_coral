<x-mail::message>
Olá, {{ $nome }}!

# {{ $aviso->titulo }}

{!! nl2br(e($aviso->corpo)) !!}

Abraço,<br>
{{ config('app.name') }}
</x-mail::message>
