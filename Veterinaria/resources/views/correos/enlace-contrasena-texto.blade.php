Hola, {!! $usuario->nombre_usuario !!}:

{!! $olvidada ? 'Recibimos una solicitud para cambiar tu contraseña.' : 'Ya puedes crear la contraseña de tu cuenta.' !!} Abre este enlace para elegirla:

{!! $enlace !!}

El enlace sirve una sola vez y caduca en {{ $horas }} horas.
Si no esperabas este correo, ignóralo y no compartas el enlace.

{!! $clinica !!}
