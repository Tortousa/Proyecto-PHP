<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <p>{{ __('Hello, :name:', ['name' => $rental->customer->name]) }}</p>

    @if($rental->status === 'confirmed')
        <h2>{{ __('Your rental is confirmed') }}</h2>

        <p>{!! __('We will be waiting for you at :branch (:address) on :date to hand over the :car.', [
            'branch'  => '<strong>' . e($rental->pickupBranch?->name) . '</strong>',
            'address' => e($rental->pickupBranch?->address),
            'date'    => '<strong>' . $rental->start_date->format('d/m/Y') . '</strong>',
            'car'     => '<strong>' . e($rental->car->maker->name . ' ' . $rental->car->model->name) . '</strong>',
        ]) !!}</p>

        <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 420px;">
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Return') }}</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->end_date->format('d/m/Y') }} · {{ $rental->returnBranch?->name }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Opening hours') }}</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ substr((string) $rental->pickupBranch?->opens_at, 0, 5) }} – {{ substr((string) $rental->pickupBranch?->closes_at, 0, 5) }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Amount') }}</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($rental->total_price, 2, ',', '.') }} €</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Deposit (refundable)') }}</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($rental->deposit_amount, 2, ',', '.') }} €</td>
            </tr>
        </table>

        <p style="margin-top: 16px;">{{ __('Bring your driving licence and your ID card or passport.') }}</p>
    @else
        <h2>{{ __('We could not confirm your request') }}</h2>

        <p>{!! __('Sorry: the :car is not available from :start to :end. You can choose another vehicle or try other dates.', [
            'car'   => '<strong>' . e($rental->car->maker->name . ' ' . $rental->car->model->name) . '</strong>',
            'start' => $rental->start_date->format('d/m/Y'),
            'end'   => $rental->end_date->format('d/m/Y'),
        ]) !!}</p>

        <p style="margin-top: 20px;">
            <a href="{{ route('home') }}#catalogo" style="background: #facc15; color: #111; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">{{ __('See available vehicles') }}</a>
        </p>
    @endif

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Segunda Marcha · {{ $rental->pickupBranch?->phone }}
    </p>

</body>
</html>
