<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <style>
        @page   { margin: 0; }
        body    { font-family: DejaVu Sans, sans-serif; color: #333; font-size: 11px; margin: 0; padding: 0; width: 100%; }
        .header { background: #1f2937; padding: 14px 20px; margin: 0 0 16px 0; width: 100%; }
        .header table { width: 100%; border-collapse: collapse; margin: 0; }
        .header table td { border: none; background: transparent; padding: 0; vertical-align: middle; }
        .header-logo img { width: 44px; height: auto; }
        .header-text { padding-left: 12px; }
        .header-text .brand { font-size: 18px; font-weight: bold; color: #facc15; }
        .header-text .tagline { font-size: 10px; color: #9ca3af; margin-top: 2px; }
        .header .number { text-align: right; color: #fff; font-size: 13px; font-weight: bold; }
        .header .number span { display: block; font-size: 10px; color: #9ca3af; font-weight: normal; }
        .content { padding: 0 20px 20px 20px; }
        h2 { font-size: 12px; color: #555; margin: 14px 0 4px 0; border-bottom: 1px solid #ddd; padding-bottom: 3px; text-transform: uppercase; }
        .cols { width: 100%; border-collapse: collapse; }
        .cols td { width: 50%; vertical-align: top; padding: 0 10px 0 0; border: none; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data th { background: #f3f4f6; text-align: left; padding: 5px 7px; font-size: 10px; color: #555; border: 1px solid #e5e7eb; }
        table.data td { padding: 5px 7px; border: 1px solid #e5e7eb; }
        table.data td.label { background: #f9fafb; font-weight: bold; width: 38%; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; background: #fef9c3; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .signatures td { width: 50%; border: 1px solid #e5e7eb; padding: 8px; vertical-align: top; height: 52px; }
        .signatures .who { font-size: 9px; color: #888; text-transform: uppercase; }
        .signatures .name { font-size: 13px; margin-top: 6px; font-style: italic; }
        ol { padding-left: 16px; margin: 4px 0; }
        ol li { margin-bottom: 3px; }
        .footer { margin-top: 18px; font-size: 9px; color: #aaa; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 8px; }
    </style>
</head>
<body>
@php
    $eur  = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
    $km   = fn ($v) => $v === null ? '—' : number_format((int) $v, 0, ',', '.') . ' km';
    $car  = $rental->car;
@endphp

    <div class="header">
        <table>
            <tr>
                <td class="header-logo" style="width:52px;">@if($logoBase64)<img src="{{ $logoBase64 }}" alt="Logo">@endif</td>
                <td class="header-text">
                    <div class="brand">Segunda Marcha</div>
                    <div class="tagline">{{ __('Vehicle rental') }}</div>
                </td>
                <td class="number"><span>{{ __('RENTAL CONTRACT') }}</span>{{ $rental->contract_number }}</td>
            </tr>
        </table>
    </div>

    <div class="content">

        <table class="cols">
            <tr>
                <td>
                    <h2>{{ __('Lessor') }}</h2>
                    <strong>Segunda Marcha</strong> · {{ $rental->pickupBranch?->name }}<br>
                    {{ $rental->pickupBranch?->address }}@if($rental->pickupBranch?->city), {{ $rental->pickupBranch->city->name }}@endif<br>
                    {{ __('Phone') }}: {{ $rental->pickupBranch?->phone }}
                </td>
                <td>
                    <h2>{{ __('Lessee') }}</h2>
                    <strong>{{ $rental->customer->name }}</strong><br>
                    {{ $rental->customer->email }}<br>
                    @if($rental->customer->phone){{ __('Phone') }}: {{ $rental->customer->phone }}@endif
                </td>
            </tr>
        </table>

        <h2>{{ __('Vehicle') }}</h2>
        <table class="data">
            <tr><td class="label">{{ __('Make and model') }}</td><td>{{ $car->maker->name }} {{ $car->model->name }} ({{ $car->year }})</td></tr>
            <tr><td class="label">{{ __('Plate') }} · VIN</td><td>{{ $car->plate ?? '—' }} · {{ $car->vin }}</td></tr>
            <tr><td class="label">{{ __('Type') }} · {{ __('Fuel') }}</td><td>{{ __($car->carType?->name ?? '') }} · {{ __($car->fuelType?->name ?? '') }}</td></tr>
        </table>

        <h2>{{ __('Rental period') }}</h2>
        <table class="data">
            <tr><th>{{ __('Pickup') }}</th><th>{{ __('Return') }}</th><th class="num">{{ __('Days') }}</th><th class="num">{{ __('Mileage limit') }}</th></tr>
            <tr>
                <td>{{ $rental->start_date->format('d/m/Y') }} · {{ $rental->pickupBranch?->name }}</td>
                <td>{{ $rental->end_date->format('d/m/Y') }} · {{ $rental->returnBranch?->name }}</td>
                <td class="num">{{ $rental->days }}</td>
                <td class="num">{{ $rental->mileage_limit ? $km($rental->mileage_limit) : __('Unlimited') }}</td>
            </tr>
        </table>

        <h2>{{ __('Financial terms') }}</h2>
        <table class="data">
            <tr><th>{{ __('Concept') }}</th><th class="num">{{ __('Quantity') }}</th><th class="num">{{ __('Price') }}</th><th class="num">{{ __('Amount') }}</th></tr>
            <tr>
                <td>{{ __('Rental') }}</td>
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
            <tr class="total"><td colspan="3">{{ __('Total (VAT included)') }}</td><td class="num">{{ $eur($rental->total_price) }}</td></tr>
            <tr><td colspan="3">{{ __('Refundable deposit (not included in the total)') }}</td><td class="num">{{ $eur($rental->deposit_amount) }}</td></tr>
        </table>

        <h2>{{ __('Handover') }}</h2>
        <table class="data">
            <tr><td class="label">{{ __('Date') }}</td><td>{{ $rental->handed_over_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
            <tr><td class="label">{{ __('Handover mileage') }}</td><td>{{ $km($rental->start_mileage) }}</td></tr>
        </table>
        <table class="signatures">
            <tr>
                <td><div class="who">{{ __('Customer signature') }}</div><div class="name">{{ $rental->customer_signature }}</div></td>
                <td><div class="who">{{ __('Staff signature') }}</div><div class="name">{{ $rental->staff_signature }}</div></td>
            </tr>
        </table>

        @if($rental->returned_at)
            <h2>{{ __('Return') }}</h2>
            <table class="data">
                <tr><td class="label">{{ __('Date') }}</td><td>{{ $rental->returned_at->format('d/m/Y H:i') }}</td></tr>
                <tr><td class="label">{{ __('Return mileage') }}</td><td>{{ $km($rental->end_mileage) }} ({{ $km($rental->end_mileage - $rental->start_mileage) }} {{ __('driven') }})</td></tr>
            </table>
            <table class="signatures">
                <tr>
                    <td><div class="who">{{ __('Customer signature') }}</div><div class="name">{{ $rental->return_customer_signature }}</div></td>
                    <td><div class="who">{{ __('Staff signature') }}</div><div class="name">{{ $rental->return_staff_signature }}</div></td>
                </tr>
            </table>
        @endif

        <h2>{{ __('Terms') }}</h2>
        <ol>
            <li>{{ __('The vehicle must be returned on the agreed date, at the return branch and during its opening hours.') }}</li>
            <li>{{ __('The deposit is held at handover and refunded on return if the vehicle has no damage beyond normal wear.') }}</li>
            <li>{{ __('Damage not covered by the insurance is charged up to the excess stated above.') }}</li>
            <li>{{ __('Signatures are stored as typed names; this document is an internal record and not a certified electronic signature.') }}</li>
        </ol>

        <div class="footer">Segunda Marcha · {{ $rental->contract_number }} · {{ __('Generated on') }} {{ now()->format('d/m/Y H:i') }}</div>
    </div>
</body>
</html>
