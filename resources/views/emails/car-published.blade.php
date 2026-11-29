<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>Nuevo vehículo en el catálogo</h2>

    <p>Hola,</p>

    <p>El vehículo <strong>{{ $car->maker->name }} {{ $car->model->name }} ({{ $car->year }})</strong>
    de la sucursal <strong>{{ $car->branch->name }}</strong> ya está visible en el catálogo público.</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 400px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Tarifa diaria</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($car->daily_rate, 0, ',', '.') }} €/{{ __('day') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Kilómetros</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($car->mileage, 0, ',', '.') }} km</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Sucursal</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $car->branch->name }} ({{ $car->city->name }})</td>
        </tr>
    </table>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Recibes este email porque gestionas esta sucursal de Segunda Marcha.
    </p>

</body>
</html>
