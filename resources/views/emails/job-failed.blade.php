<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>Un envío ha fallado</h2>

    <p>El job <strong>{{ $job }}</strong> no se ha podido completar tras agotar sus reintentos.</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 520px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Qué enviaba</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $context }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Error</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $error }}</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">
        Puedes reintentarlo o descartarlo desde el panel de administración, en <strong>Envíos fallidos</strong>.
    </p>

    <p style="margin-top: 20px;">
        <a href="{{ route('admin.users.index') }}" style="background: #facc15; color: #111; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">Ir al panel</a>
    </p>

</body>
</html>
