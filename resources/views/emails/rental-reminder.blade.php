<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>Mañana recoges tu vehículo</h2>

    <p>Hola, {{ $rental->customer->name }}:</p>

    <p>Te recordamos que mañana, <strong>{{ $rental->start_date->format('d/m/Y') }}</strong>, te entregamos el
    <strong>{{ $rental->car->maker->name }} {{ $rental->car->model->name }}</strong> en
    <strong>{{ $rental->pickupBranch?->name }}</strong> ({{ $rental->pickupBranch?->address }}),
    de {{ substr((string) $rental->pickupBranch?->opens_at, 0, 5) }} a {{ substr((string) $rental->pickupBranch?->closes_at, 0, 5) }}.</p>

    <p>No olvides el carné de conducir y el DNI o pasaporte. La fianza
    ({{ number_format($rental->deposit_amount, 2, ',', '.') }} €) se retiene al recoger el coche y se devuelve al entregarlo.</p>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Segunda Marcha · {{ $rental->pickupBranch?->phone }}
    </p>

</body>
</html>
