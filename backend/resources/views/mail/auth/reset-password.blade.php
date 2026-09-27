<x-mail::message>
# ¡Hola, {{ $name }}!

Recibimos una solicitud para restablecer la contraseña de tu cuenta.

<x-mail::button :url="$url">
Restablecer contraseña
</x-mail::button>

El enlace vence en {{ $expiresInMinutes }} minutos. Si no lo pediste, ignora este correo.

@lang('Regards,')<br>
{{ config('app.name') }}

<x-slot:subcopy>
@lang(
    "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\n".
    'into your web browser:',
    ['actionText' => 'Restablecer contraseña']
) <span class="break-all">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
