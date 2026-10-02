<x-mail::message preheader="Usa este enlace para elegir una contraseña nueva." :action-url="$url">
# Restablece tu contraseña

¡Hola, {{ $name }}!

Recibimos una solicitud para restablecer la contraseña de tu cuenta.

<x-mail::button :url="$url" align="left">
Restablecer contraseña
</x-mail::button>

<x-mail::note>
El enlace vence en {{ $expiresInMinutes }} minutos. Si no lo pediste, ignora este correo.
</x-mail::note>
</x-mail::message>
