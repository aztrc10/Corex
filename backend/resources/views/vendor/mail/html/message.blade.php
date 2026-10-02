@props(['preheader' => null, 'actionUrl' => null])
<x-mail::layout>
{{-- Preheader --}}
@isset($preheader)
<x-slot:preheader>
{{ $preheader }}
</x-slot:preheader>
@endisset

{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.frontend_url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($actionUrl)
<x-slot:subcopy>
<x-mail::subcopy>
¿El botón no funciona? Copia y pega este enlace en tu navegador:

<span class="break-all">[{{ $actionUrl }}]({{ $actionUrl }})</span>
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
{{ config('app.name') }} · Practica algoritmos y repasa cada patrón cuando tu memoria lo necesita.

Este es un mensaje automático; no lo respondas. © {{ date('Y') }} {{ config('app.name') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
