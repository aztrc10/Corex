<x-mail::message preheader="Confirma tu correo para activar tu cuenta de Corex." :action-url="$url">
# Confirma tu correo

¡Hola, {{ $name }}!

Confirma tu correo para activar tu cuenta de Corex.

<x-mail::button :url="$url" align="left">
Confirmar correo
</x-mail::button>

<x-mail::note>
El enlace vence en {{ $expiresInMinutes }} minutos. Si no creaste esta cuenta, ignora este correo.
</x-mail::note>
</x-mail::message>
