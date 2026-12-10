<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('New rental request') }}</h2>

    <p>{{ __('Hello,') }}</p>

    <p>{!! __(':customer has requested the :car (:plate) to pick it up at :branch.', [
        'customer' => '<strong>' . e($rental->customer->name) . '</strong>',
        'car'      => '<strong>' . e($rental->car->maker->name . ' ' . $rental->car->model->name) . '</strong>',
        'plate'    => e($rental->car->plate),
        'branch'   => '<strong>' . e($rental->pickupBranch?->name) . '</strong>',
    ]) !!}</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 420px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Dates') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->start_date->format('d/m/Y') }} → {{ $rental->end_date->format('d/m/Y') }} ({{ $rental->days }} {{ __('days') }})</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Amount') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($rental->total_price, 2, ',', '.') }} €</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Contact') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->customer->email }}@if($rental->customer->phone) · {{ $rental->customer->phone }}@endif</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">
        <a href="{{ route('rentals.index') }}" style="background: #facc15; color: #111; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">{{ __('Review the request') }}</a>
    </p>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        {{ __('You receive this email because you work at this Segunda Marcha branch.') }}
    </p>

</body>
</html>
