<x-mail::message>
# ¡Hola, {{ $name }}!

Alguien intentó crear una cuenta de Corex con tu correo, pero ya tienes una.

<x-mail::button :url="$url">
Iniciar sesión
</x-mail::button>

Si olvidaste tu contraseña, puedes restablecerla desde la pantalla de inicio de sesión. Si no fuiste tú, ignora este correo.

@lang('Regards,')<br>
{{ config('app.name') }}

<x-slot:subcopy>
@lang(
    "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\n".
    'into your web browser:',
    ['actionText' => 'Iniciar sesión']
) <span class="break-all">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
