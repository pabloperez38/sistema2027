<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña | VentaNexo</title>
</head>

<body style="margin:0; padding:0; background-color:#f5f5f9; font-family:Arial, Helvetica, sans-serif; color:#566a7f;">

    <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
        style="background-color:#f5f5f9; padding:35px 15px;">
        <tr>
            <td align="center">

                <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
                    style="max-width:600px; background-color:#ffffff; border-radius:10px; overflow:hidden;">

                    <!-- Encabezado -->
                    <tr>
                        <td align="center" style="padding:30px 20px 20px;">
                            <a href="https://ventanexo.com.ar" style="text-decoration:none;">
                                <img src="https://www.ventanexo.com.ar/images/ventanexo.png" alt="VentaNexo"
                                    width="220" style="display:block; max-width:220px; height:auto; border:0;">
                            </a>
                        </td>
                    </tr>

                    <!-- Línea de color -->
                    <tr>
                        <td style="height:5px; background-color:#696cff;"></td>
                    </tr>

                    <!-- Contenido -->
                    <tr>
                        <td style="padding:35px 35px 25px;">

                            <h2 style="margin:0 0 20px; color:#566a7f; font-size:23px; font-weight:600;">
                                ¡Hola!
                            </h2>

                            @if ($esInvitacion)
                                <p style="font-size:15px; line-height:1.7; margin:0 0 20px;">
                                    Tu cuenta de administrador en <strong>VentaNexo</strong> ya está creada.
                                    Para comenzar a utilizar tu tienda, necesitás establecer tu contraseña.
                                </p>

                                <p style="font-size:15px; line-height:1.7; margin:0 0 25px;">
                                    Hacé clic en el siguiente botón para crearla:
                                </p>
                            @else
                                <p style="font-size:15px; line-height:1.7; margin:0 0 20px;">
                                    Recibimos una solicitud para restablecer la contraseña de tu cuenta
                                    en <strong>VentaNexo</strong>.
                                </p>

                                <p style="font-size:15px; line-height:1.7; margin:0 0 25px;">
                                    Para crear una nueva contraseña, hacé clic en el siguiente botón:
                                </p>
                            @endif

                            <!-- Botón -->
                            <table cellpadding="0" cellspacing="0" role="presentation" align="center">
                                <tr>
                                    <td align="center" bgcolor="#696cff" style="border-radius:6px;">
                                        <a href="{{ $url }}"
                                            style="display:inline-block; padding:14px 30px; color:#ffffff;
                                            font-size:15px; font-weight:bold; text-decoration:none;
                                            border-radius:6px;">
                                            {{ $esInvitacion ? 'Establecer contraseña' : 'Restablecer contraseña' }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="font-size:14px; line-height:1.7; margin:30px 0 10px;">
                                Este enlace estará disponible durante <strong>60 minutos</strong>.
                            </p>

                            <p style="font-size:14px; line-height:1.7; margin:0;">
                                Si no solicitaste restablecer tu contraseña, podés ignorar este correo.
                                Tu cuenta seguirá siendo segura.
                            </p>

                        </td>
                    </tr>

                    <!-- Separador -->
                    <tr>
                        <td style="padding:0 35px;">
                            <div style="border-top:1px solid #e7e7e7;"></div>
                        </td>
                    </tr>

                    <!-- Pie -->
                    <tr>
                        <td align="center" style="padding:25px 30px 30px;">

                            <p style="font-size:13px; color:#8592a3; margin:0 0 8px;">
                                Sistema de Ventas <strong>VentaNexo</strong>
                            </p>

                            <a href="https://ventanexo.com.ar"
                                style="font-size:13px; color:#696cff; text-decoration:none;">
                                www.ventanexo.com.ar
                            </a>

                            <p style="font-size:11px; color:#a1acb8; margin:18px 0 0;">
                                Este es un mensaje automático. Por favor, no respondas a este correo.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>
