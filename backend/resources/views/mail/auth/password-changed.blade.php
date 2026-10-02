<x-mail::message preheader="Si no fuiste tú, restablece tu contraseña de inmediato." :action-url="$url">
# Tu contraseña cambió

¡Hola, {{ $name }}!

La contraseña de tu cuenta se cambió y cerramos tus otras sesiones abiertas.

<x-mail::panel>
**¿No fuiste tú?** Restablece tu contraseña de inmediato.
</x-mail::panel>

<x-mail::button :url="$url" align="left">
Restablecer contraseña
</x-mail::button>

<x-mail::note>
Si fuiste tú, no necesitas hacer nada.
</x-mail::note>
</x-mail::message>
