<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('Thank you for renting with us') }}</h2>

    <p>{{ __('Hello, :name:', ['name' => $rental->customer->name]) }}</p>

    <p>{!! __('We have registered the return of the :car. Please find attached invoice :number as a PDF.', [
        'car'    => '<strong>' . e($rental->car->maker->name . ' ' . $rental->car->model->name) . '</strong>',
        'number' => '<strong>' . e($invoice->number) . '</strong>',
    ]) !!}</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 420px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Period') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->start_date->format('d/m/Y') }} → {{ $rental->end_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Total (VAT included)') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($invoice->total, 2, ',', '.') }} €</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Deposit') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->deposit_status === 'returned' ? __('Refunded') : __('Pending') }} ({{ number_format($rental->deposit_amount, 2, ',', '.') }} €)</td>
        </tr>
    </table>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Segunda Marcha · {{ $rental->returnBranch?->name }}
    </p>

</body>
</html>
