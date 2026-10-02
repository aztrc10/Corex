<x-mail::message preheader="Alguien intentó registrarse con tu correo, pero ya tienes una cuenta." :action-url="$url">
# Ya tienes una cuenta

¡Hola, {{ $name }}!

Alguien intentó crear una cuenta de Corex con tu correo, pero ya tienes una.

<x-mail::button :url="$url" align="left">
Iniciar sesión
</x-mail::button>

<x-mail::note>
Si olvidaste tu contraseña, puedes restablecerla desde la pantalla de inicio de sesión. Si no fuiste tú, ignora este correo.
</x-mail::note>
</x-mail::message>
