<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('New vehicle in the catalogue') }}</h2>

    <p>{{ __('Hello,') }}</p>

    <p>{!! __('The vehicle :car from branch :branch is now visible in the public catalogue.', [
        'car'    => '<strong>' . e($car->maker->name . ' ' . $car->model->name . ' (' . $car->year . ')') . '</strong>',
        'branch' => '<strong>' . e($car->branch->name) . '</strong>',
    ]) !!}</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 400px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Daily rate') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($car->daily_rate, 0, ',', '.') }} €/{{ __('day') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Mileage') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($car->mileage, 0, ',', '.') }} km</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Branch') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $car->branch->name }} ({{ $car->city->name }})</td>
        </tr>
    </table>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        {{ __('You receive this email because you manage this Segunda Marcha branch.') }}
    </p>

</body>
</html>
