<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>Nueva solicitud de reserva</h2>

    <p>Hola,</p>

    <p><strong>{{ $rental->customer->name }}</strong> ha solicitado el
    <strong>{{ $rental->car->maker->name }} {{ $rental->car->model->name }}</strong> ({{ $rental->car->plate }})
    para recogerlo en <strong>{{ $rental->pickupBranch?->name }}</strong>.</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 420px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Fechas</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->start_date->format('d/m/Y') }} → {{ $rental->end_date->format('d/m/Y') }} ({{ $rental->days }} días)</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Importe</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($rental->total_price, 2, ',', '.') }} €</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Contacto</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->customer->email }}@if($rental->customer->phone) · {{ $rental->customer->phone }}@endif</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">
        <a href="{{ route('rentals.index') }}" style="background: #facc15; color: #111; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">Revisar la solicitud</a>
    </p>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Recibes este email porque trabajas en esta sucursal de Segunda Marcha.
    </p>

</body>
</html>
