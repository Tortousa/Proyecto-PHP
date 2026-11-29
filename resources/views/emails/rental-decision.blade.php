<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <p>Hola, {{ $rental->customer->name }}:</p>

    @if($rental->status === 'confirmed')
        <h2>Tu reserva está confirmada</h2>

        <p>Te esperamos en <strong>{{ $rental->pickupBranch?->name }}</strong>
        ({{ $rental->pickupBranch?->address }}) el <strong>{{ $rental->start_date->format('d/m/Y') }}</strong>
        para entregarte el <strong>{{ $rental->car->maker->name }} {{ $rental->car->model->name }}</strong>.</p>

        <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 420px;">
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Devolución</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->end_date->format('d/m/Y') }} en {{ $rental->returnBranch?->name }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Horario</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ substr((string) $rental->pickupBranch?->opens_at, 0, 5) }} – {{ substr((string) $rental->pickupBranch?->closes_at, 0, 5) }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Importe</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($rental->total_price, 2, ',', '.') }} €</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Fianza (se devuelve)</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($rental->deposit_amount, 2, ',', '.') }} €</td>
            </tr>
        </table>

        <p style="margin-top: 16px;">Trae tu carné de conducir y el DNI o pasaporte.</p>
    @else
        <h2>No hemos podido confirmar tu solicitud</h2>

        <p>Lo sentimos: el <strong>{{ $rental->car->maker->name }} {{ $rental->car->model->name }}</strong>
        no está disponible del {{ $rental->start_date->format('d/m/Y') }} al {{ $rental->end_date->format('d/m/Y') }}.
        Puedes elegir otro vehículo o probar con otras fechas.</p>

        <p style="margin-top: 20px;">
            <a href="{{ route('home') }}#catalogo" style="background: #facc15; color: #111; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">Ver vehículos disponibles</a>
        </p>
    @endif

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Segunda Marcha · {{ $rental->pickupBranch?->phone }}
    </p>

</body>
</html>
