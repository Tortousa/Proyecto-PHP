<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <style>
        @page   { margin: 0; }
        body    { font-family: DejaVu Sans, sans-serif; color: #333; font-size: 12px; margin: 0; padding: 0; width: 100%; }
        .header { background: #1f2937; padding: 14px 20px; margin: 0 0 20px 0; width: 100%; }
        .header table { width: 100%; border-collapse: collapse; margin: 0; }
        .header table td { border: none; background: transparent; padding: 0; vertical-align: middle; }
        .header-logo img { width: 44px; height: auto; }
        .header-text { padding-left: 12px; }
        .header-text .brand { font-size: 18px; font-weight: bold; color: #facc15; }
        .header-text .tagline { font-size: 10px; color: #9ca3af; margin-top: 2px; }
        .header .number { text-align: right; color: #fff; font-size: 14px; font-weight: bold; }
        .header .number span { display: block; font-size: 10px; color: #9ca3af; font-weight: normal; }
        .content { padding: 0 20px 20px 20px; }
        h1 { font-size: 20px; color: #1f2937; margin: 0 0 12px 0; }
        h2 { font-size: 13px; color: #555; margin-top: 18px; border-bottom: 1px solid #ddd; padding-bottom: 4px; }
        .parties { width: 100%; border-collapse: collapse; }
        .parties td { width: 50%; vertical-align: top; padding: 0 10px 0 0; border: none; }
        .parties strong { color: #1f2937; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.lines th { background: #f3f4f6; text-align: left; padding: 6px 8px; font-size: 11px; color: #555; border: 1px solid #e5e7eb; }
        table.lines td { padding: 6px 8px; border: 1px solid #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
        table.totals { width: 45%; margin-left: 55%; border-collapse: collapse; margin-top: 12px; }
        table.totals td { padding: 6px 8px; border: 1px solid #e5e7eb; }
        table.totals tr.grand td { background: #1f2937; color: #facc15; font-weight: bold; font-size: 14px; }
        .note { margin-top: 16px; font-size: 11px; color: #555; background: #fef9c3; padding: 8px 10px; border-radius: 4px; }
        .footer { margin-top: 30px; font-size: 10px; color: #aaa; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 10px; }
    </style>
</head>
<body>
@php
    $eur = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
@endphp

    <div class="header">
        <table>
            <tr>
                <td class="header-logo" style="width:52px;">
                    @if($logoBase64)<img src="{{ $logoBase64 }}" alt="Logo">@endif
                </td>
                <td class="header-text">
                    <div class="brand">Segunda Marcha</div>
                    <div class="tagline">{{ __('Vehicle rental') }}</div>
                </td>
                <td class="number">
                    <span>{{ __('INVOICE') }}</span>{{ $invoice->number }}
                </td>
            </tr>
        </table>
    </div>

    <div class="content">

        <table class="parties">
            <tr>
                <td>
                    <h2>{{ __('Issuer') }}</h2>
                    <strong>Segunda Marcha</strong><br>
                    {{ $rental->pickupBranch?->name }}<br>
                    {{ $rental->pickupBranch?->address }}@if($rental->pickupBranch?->city), {{ $rental->pickupBranch->city->name }}@endif<br>
                    {{ __('Phone') }}: {{ $rental->pickupBranch?->phone }}
                </td>
                <td>
                    <h2>{{ __('Customer') }}</h2>
                    <strong>{{ $rental->customer->name }}</strong><br>
                    {{ $rental->customer->email }}<br>
                    @if($rental->customer->phone){{ __('Phone') }}: {{ $rental->customer->phone }}<br>@endif
                    {{ __('Issue date') }}: {{ $invoice->issued_at->format('d/m/Y') }}
                </td>
            </tr>
        </table>

        <h2>{{ __('Rental') }}</h2>
        <table class="lines">
            <tr><th>{{ __('Vehicle') }}</th><th>{{ __('Contract') }}</th><th>{{ __('Pickup') }}</th><th>{{ __('Return') }}</th><th class="num">Km</th></tr>
            <tr>
                <td>{{ $rental->car->maker->name }} {{ $rental->car->model->name }} · {{ $rental->car->plate }}</td>
                <td>{{ $rental->contract_number ?? '—' }}</td>
                <td>{{ $rental->start_date->format('d/m/Y') }}<br><small>{{ $rental->pickupBranch?->name }}</small></td>
                <td>{{ $rental->end_date->format('d/m/Y') }}<br><small>{{ $rental->returnBranch?->name }}</small></td>
                <td class="num">
                    @if($rental->start_mileage !== null && $rental->end_mileage !== null)
                        {{ number_format($rental->end_mileage - $rental->start_mileage, 0, ',', '.') }}
                    @else — @endif
                </td>
            </tr>
        </table>

        <h2>{{ __('Concepts') }}</h2>
        <table class="lines">
            <tr><th>{{ __('Concept') }}</th><th class="num">{{ __('Quantity') }}</th><th class="num">{{ __('Price') }}</th><th class="num">{{ __('Amount') }}</th></tr>
            <tr>
                <td>{{ __('Rental') }} ({{ trans_choice(':count day|:count days', $rental->days) }})</td>
                <td class="num">{{ $rental->days }}</td>
                <td class="num">{{ $eur($rental->daily_rate) }}/{{ __('day') }}</td>
                <td class="num">{{ $eur($rental->base_amount) }}</td>
            </tr>
            @if($rental->insurance)
                <tr>
                    <td>{{ __('Insurance') }} {{ __($rental->insurance->name) }} ({{ __('excess') }} {{ $eur($rental->insurance_deductible) }})</td>
                    <td class="num">{{ $rental->days }}</td>
                    <td class="num">{{ $eur($rental->insurance_daily_rate) }}/{{ __('day') }}</td>
                    <td class="num">{{ $eur($rental->insurance_amount) }}</td>
                </tr>
            @endif
            @foreach($rental->extras as $extra)
                <tr>
                    <td>{{ __($extra->name) }}</td>
                    <td class="num">{{ $extra->pivot->quantity }}</td>
                    <td class="num">{{ $eur($extra->pivot->unit_price) }}{{ $extra->pivot->pricing_type === 'per_day' ? '/' . __('day') : '' }}</td>
                    <td class="num">{{ $eur($extra->pivot->subtotal) }}</td>
                </tr>
            @endforeach
        </table>

        <table class="totals">
            <tr><td>{{ __('Taxable base') }}</td><td class="num">{{ $eur($invoice->base_amount) }}</td></tr>
            <tr><td>{{ __('VAT') }} ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2, ',', ''), '0'), ',') }} %)</td><td class="num">{{ $eur($invoice->tax_amount) }}</td></tr>
            <tr class="grand"><td>{{ __('Total') }}</td><td class="num">{{ $eur($invoice->total) }}</td></tr>
        </table>

        <div class="note">
            {{ __('The deposit of :amount is not part of the invoice:', ['amount' => $eur($rental->deposit_amount)]) }}
            {{ $rental->deposit_status === 'returned' ? __('it was refunded when the rental was closed.') : __('it is handled separately.') }}
            @if($invoice->paid_at) {{ __('Paid on :date.', ['date' => $invoice->paid_at->format('d/m/Y')]) }} @else {{ __('Pending payment.') }} @endif
        </div>

        <div class="footer">
            Segunda Marcha · {{ __('Invoice') }} {{ $invoice->number }} · {{ __('Generated on') }} {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>
</body>
</html>
