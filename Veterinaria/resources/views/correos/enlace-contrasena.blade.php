{{-- Mismos colores que el acceso (auth/login). Tablas y estilos en línea: Gmail y Outlook ignoran el resto. --}}
@php($boton = $olvidada ? 'Cambiar contraseña' : 'Crear contraseña')
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title>{{ $boton }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F0FDFA;">
<div style="display:none;max-height:0;overflow:hidden;">Elige tu nueva contraseña. El enlace caduca en {{ $horas }} horas.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F0FDFA" style="background-color:#F0FDFA;font-family:'Instrument Sans','Segoe UI',Arial,sans-serif;color:#1A1B22;">
  <tr><td align="center" style="padding:32px 16px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px;background-color:#FFFFFF;border:1px solid #CCFBF1;border-radius:24px;border-collapse:separate;overflow:hidden;">
      <tr><td bgcolor="#0F766E" style="padding:28px 32px;background-color:#0F766E;background-image:linear-gradient(135deg,#0F766E,#115E59);border-radius:23px 23px 0 0;">
        <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
          <td width="44" height="44" align="center" valign="middle" bgcolor="#2B8780" style="width:44px;height:44px;background-color:#2B8780;border-radius:14px;color:#FFFFFF;font-size:20px;font-weight:bold;">{{ mb_strtoupper(mb_substr($clinica, 0, 1)) }}</td>
          <td style="padding-left:14px;color:#FFFFFF;">
            <div style="font-family:'Red Hat Text','Segoe UI',Arial,sans-serif;font-size:20px;line-height:1.25;font-weight:bold;">{{ $clinica }}</div>
            <div style="font-size:14px;line-height:1.4;color:#E6F4F2;">Cuidamos a tus mejores amigos</div>
          </td>
        </tr></table>
      </td></tr>
      <tr><td style="padding:32px;">
        <h1 style="margin:0 0 16px;font-family:'Red Hat Text','Segoe UI',Arial,sans-serif;font-size:24px;line-height:1.25;color:#115E59;">{{ $olvidada ? 'Recupera tu contraseña' : 'Crea tu contraseña' }}</h1>
        <p style="margin:0 0 12px;font-size:16px;line-height:1.55;">Hola, {{ $usuario->nombre_usuario }}:</p>
        <p style="margin:0 0 24px;font-size:16px;line-height:1.55;">{{ $olvidada ? 'Recibimos una solicitud para cambiar tu contraseña.' : 'Ya puedes crear la contraseña de tu cuenta.' }} Pulsa el botón para elegirla.</p>
        <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
          <td align="center" bgcolor="#0F766E" style="background-color:#0F766E;border-radius:16px;">
            <a href="{{ $enlace }}" style="display:inline-block;padding:14px 28px;font-size:16px;font-weight:bold;color:#FFFFFF;text-decoration:none;">{{ $boton }}</a>
          </td>
        </tr></table>
        <p style="margin:24px 0 0;padding:14px 16px;background-color:#F0FDFA;border-radius:12px;font-size:14px;line-height:1.5;color:#115E59;">El enlace sirve una sola vez y caduca en {{ $horas }} horas.{{ $olvidada ? ' Hasta que lo uses, tu contraseña actual sigue funcionando.' : '' }}</p>
        <p style="margin:24px 0 0;font-size:13px;line-height:1.5;color:#444653;">Si el botón no funciona, copia esta dirección en el navegador:<br><a href="{{ $enlace }}" style="color:#0F766E;word-break:break-all;">{{ $enlace }}</a></p>
      </td></tr>
      <tr><td style="padding:20px 32px;border-top:1px solid #E1E1EE;font-size:13px;line-height:1.5;color:#5D5F6E;">Si no esperabas este correo, ignóralo y no compartas el enlace.</td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
