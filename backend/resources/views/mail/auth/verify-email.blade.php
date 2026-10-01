<x-mail::message>
# ¡Hola, {{ $name }}!

Confirma tu correo para activar tu cuenta de Corex.

<x-mail::button :url="$url">
Confirmar correo
</x-mail::button>

El enlace vence en {{ $expiresInMinutes }} minutos. Si no creaste esta cuenta, ignora este correo.

@lang('Regards,')<br>
{{ config('app.name') }}

<x-slot:subcopy>
@lang(
    "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\n".
    'into your web browser:',
    ['actionText' => 'Confirmar correo']
) <span class="break-all">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
