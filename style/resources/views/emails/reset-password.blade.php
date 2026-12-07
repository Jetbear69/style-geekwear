<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña - Style</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        .container {
            max-width: 560px;
            margin: 0 auto;
            padding: 24px;
        }
        .card {
            background-color: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
            overflow: hidden;
        }
        .header {
            padding: 28px 24px;
            text-align: center;
        }
        .header img {
            max-width: 180px;
        }
        .body {
            padding: 28px 24px 24px;
            color: #374151;
            font-size: 14px;
            line-height: 1.6;
        }
        .body p {
            margin: 0 0 14px;
        }
        .button {
            display: inline-block;
            padding: 12px 20px;
            background-color: #1F2937;
            color: #ffffff;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            margin: 10px 0 18px;
        }
        .footer {
            background: linear-gradient(135deg, #4c1d95, #7c3aed);
            padding: 16px 24px 24px;
            text-align: center;
            color: #ffffff;
            font-size: 12px;
            line-height: 1.5;
        }
        .footer a {
            color: #7c3aed;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <img src="{{ isset($message) ? $message->embed(public_path('images/logo.png')) : asset('images/logo.png') }}" alt="Style" width="180" style="display: block; margin: 0 auto; max-width: 180px; border: 0;" />
            </div>

            <div class="body">
                <p>Hola, {{ optional($notifiable)->full_name ?? 'usuario' }}:</p>
                <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta. Puedes hacerlo directamente desde el siguiente botón:</p>

                <div style="text-align: left;">
                    <a class="button" href="{{ $url }}">
                        Restablecer contraseña
                    </a>
                </div>
                <div style="text-align: left; margin-top: 10px;">
                    <p>Si el botón no funciona, copia y pega el siguiente enlace en tu navegador:</p>
                    <p><a style="color: #7c3aed; text-decoration: none;" href="{{ $url }}">{{ $url }}</a></p>

                <p>Este enlace vence en 60 minutos. Si no solicitaste el restablecimiento, ignorá este correo y tu cuenta seguirá protegida.</p>
            </div>
                <div class="footer">
                <p>© {{ date('Y') }} Style. Todos los derechos reservados.</p>
            </div>
        </div>
    </div>
</body>
</html>
