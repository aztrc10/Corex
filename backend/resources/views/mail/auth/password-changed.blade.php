<x-mail::message>
# ¡Hola, {{ $name }}!

La contraseña de tu cuenta se cambió y cerramos tus otras sesiones abiertas.

<x-mail::button :url="$url">
Restablecer contraseña
</x-mail::button>

Si no fuiste tú, restablece tu contraseña de inmediato.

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
