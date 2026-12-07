<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensaje de contacto - Style</title>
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
        .label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 2px;
        }
        .value {
            margin-bottom: 16px;
            color: #111827;
        }
        .message {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px;
            white-space: pre-wrap;
            color: #111827;
        }
        .footer {
            background: linear-gradient(135deg, #4c1d95, #7c3aed);
            padding: 16px 24px 24px;
            text-align: center;
            color: #ffffff;
            font-size: 12px;
            line-height: 1.5;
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
                <p><strong>Nuevo mensaje desde el formulario de contacto</strong></p>

                <p class="label">Nombre</p>
                <p class="value">{{ $senderName }}</p>

                <p class="label">Correo</p>
                <p class="value"><a style="color: #7c3aed; text-decoration: none;" href="mailto:{{ $senderEmail }}">{{ $senderEmail }}</a></p>

                <p class="label">Motivo</p>
                <p class="value">{{ $subjectLabel }}</p>

                <p class="label">Mensaje</p>
                <div class="message">{{ $bodyMessage }}</div>
            </div>

            <div class="footer">
                <p>© {{ date('Y') }} Style. Todos los derechos reservados.</p>
            </div>
        </div>
    </div>
</body>
</html>
