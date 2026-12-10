<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('Tomorrow you pick up your vehicle') }}</h2>

    <p>{{ __('Hello, :name:', ['name' => $rental->customer->name]) }}</p>

    <p>{!! __('A reminder that tomorrow, :date, we hand you the :car at :branch (:address), from :opens to :closes.', [
        'date'    => '<strong>' . $rental->start_date->format('d/m/Y') . '</strong>',
        'car'     => '<strong>' . e($rental->car->maker->name . ' ' . $rental->car->model->name) . '</strong>',
        'branch'  => '<strong>' . e($rental->pickupBranch?->name) . '</strong>',
        'address' => e($rental->pickupBranch?->address),
        'opens'   => substr((string) $rental->pickupBranch?->opens_at, 0, 5),
        'closes'  => substr((string) $rental->pickupBranch?->closes_at, 0, 5),
    ]) !!}</p>

    <p>{{ __('Do not forget your driving licence and your ID card or passport. The deposit (:amount €) is held when you pick up the vehicle and refunded when you return it.', [
        'amount' => number_format($rental->deposit_amount, 2, ',', '.'),
    ]) }}</p>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Segunda Marcha · {{ $rental->pickupBranch?->phone }}
    </p>

</body>
</html>
