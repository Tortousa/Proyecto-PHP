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
        .header .period { text-align: right; color: #fff; font-size: 12px; font-weight: bold; }
        .header .period span { display: block; font-size: 10px; color: #9ca3af; font-weight: normal; }
        .content { padding: 0 20px 20px 20px; }
        h1 { font-size: 17px; color: #1f2937; margin: 0 0 10px 0; }
        h2 { font-size: 12px; color: #555; margin: 16px 0 4px 0; border-bottom: 1px solid #ddd; padding-bottom: 3px; text-transform: uppercase; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px; }
        .kpis td { width: 25%; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px 10px; vertical-align: top; }
        .kpis .label { font-size: 9px; color: #777; text-transform: uppercase; }
        .kpis .value { font-size: 17px; font-weight: bold; color: #1f2937; margin-top: 3px; }
        .kpis .sub { font-size: 9px; color: #888; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data th { background: #f3f4f6; text-align: left; padding: 5px 7px; font-size: 10px; color: #555; border: 1px solid #e5e7eb; }
        table.data td { padding: 5px 7px; border: 1px solid #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
        .bar { background: #e5e7eb; height: 7px; width: 100%; }
        .bar div { background: #facc15; height: 7px; }
        .cols { width: 100%; border-collapse: collapse; }
        .cols > tbody > tr > td { width: 50%; vertical-align: top; padding-right: 10px; border: none; }
        .note { font-size: 9px; color: #888; margin-top: 6px; }
        .footer { margin-top: 18px; font-size: 9px; color: #aaa; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 8px; }
    </style>
</head>
<body>
@php
    $eur = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
    $pct = fn ($v) => number_format((float) $v, 1, ',', '.') . ' %';
@endphp

    <div class="header">
        <table>
            <tr>
                <td class="header-logo" style="width:52px;">@if($logoBase64)<img src="{{ $logoBase64 }}" alt="Logo">@endif</td>
                <td class="header-text">
                    <div class="brand">Segunda Marcha</div>
                    <div class="tagline">{{ __('Vehicle rental') }}</div>
                </td>
                <td class="period"><span>{{ __('ACTIVITY REPORT') }}</span>{{ $report['from']->format('d/m/Y') }} – {{ $report['to']->format('d/m/Y') }}</td>
            </tr>
        </table>
    </div>

    <div class="content">
        <h1>{{ $report['branch'] ? $report['branch']->code . ' · ' . $report['branch']->name : __('All branches') }}</h1>

        <table class="kpis">
            <tr>
                <td>
                    <div class="label">{{ __('Rentals') }}</div>
                    <div class="value">{{ $report['rentals']['total'] }}</div>
                    <div class="sub">{{ __('Average') }}: {{ $report['rentals']['avg_days'] }} {{ __('days') }}</div>
                </td>
                <td>
                    <div class="label">{{ __('Invoiced revenue') }}</div>
                    <div class="value">{{ $eur($report['revenue']['total']) }}</div>
                    <div class="sub">{{ $report['revenue']['invoices'] }} {{ __('invoices') }}</div>
                </td>
                <td>
                    <div class="label">{{ __('Fleet occupancy') }}</div>
                    <div class="value">{{ $pct($report['occupancy']['percent']) }}</div>
                    <div class="sub">{{ $report['occupancy']['rented_days'] }} / {{ $report['occupancy']['capacity'] }} {{ __('car-days') }}</div>
                </td>
                <td>
                    <div class="label">{{ __('Average ticket') }}</div>
                    <div class="value">{{ $eur($report['revenue']['avg_ticket']) }}</div>
                    <div class="sub">{{ __('Fleet') }}: {{ $report['occupancy']['fleet'] }} {{ __('vehicles') }}</div>
                </td>
            </tr>
        </table>

        <table class="cols">
            <tr>
                <td>
                    <h2>{{ __('Rentals by status') }}</h2>
                    <table class="data">
                        <tr><th>{{ __('Status') }}</th><th class="num">{{ __('Rentals') }}</th><th style="width:40%">%</th></tr>
                        @foreach($report['rentals']['by_status'] as $row)
                            @php($share = $report['rentals']['total'] ? $row['count'] * 100 / $report['rentals']['total'] : 0)
                            <tr>
                                <td>{{ __($row['label']) }}</td>
                                <td class="num">{{ $row['count'] }}</td>
                                <td><div class="bar"><div style="width: {{ round($share) }}%"></div></div></td>
                            </tr>
                        @endforeach
                    </table>
                </td>
                <td>
                    <h2>{{ __('Invoicing') }}</h2>
                    <table class="data">
                        <tr><td>{{ __('Taxable base') }}</td><td class="num">{{ $eur($report['revenue']['base']) }}</td></tr>
                        <tr><td>{{ __('VAT') }}</td><td class="num">{{ $eur($report['revenue']['tax']) }}</td></tr>
                        <tr><td><strong>{{ __('Total') }}</strong></td><td class="num"><strong>{{ $eur($report['revenue']['total']) }}</strong></td></tr>
                        <tr><td>{{ __('Booked in the period') }}</td><td class="num">{{ $eur($report['rentals']['booked']) }}</td></tr>
                    </table>

                    <h2>{{ __('Workshop') }}</h2>
                    <table class="data">
                        <tr><td>{{ __('Work orders opened') }}</td><td class="num">{{ $report['workshop']['opened'] }}</td></tr>
                        <tr><td>{{ __('Completed orders') }}</td><td class="num">{{ $report['workshop']['completed'] }}</td></tr>
                        <tr><td>{{ __('Cost') }}</td><td class="num">{{ $eur($report['workshop']['cost']) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <h2>{{ __('Most rented vehicles') }}</h2>
        @if($report['top_cars']->isEmpty())
            <p>{{ __('No rentals in this period.') }}</p>
        @else
            <table class="data">
                <tr><th>{{ __('Vehicle') }}</th><th>{{ __('Plate') }}</th><th class="num">{{ __('Rentals') }}</th><th class="num">{{ __('Days') }}</th><th class="num">{{ __('Amount') }}</th></tr>
                @foreach($report['top_cars'] as $row)
                    <tr>
                        <td>{{ $row['car']->maker->name }} {{ $row['car']->model->name }}</td>
                        <td>{{ $row['car']->plate }}</td>
                        <td class="num">{{ $row['rentals'] }}</td>
                        <td class="num">{{ $row['days'] }}</td>
                        <td class="num">{{ $eur($row['amount']) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if($report['branches']->isNotEmpty())
            <h2>{{ __('By branch') }}</h2>
            <table class="data">
                <tr><th>{{ __('Branch') }}</th><th class="num">{{ __('Rentals') }}</th><th class="num">{{ __('Revenue') }}</th><th class="num">{{ __('Fleet') }}</th><th class="num">{{ __('Occupancy') }}</th></tr>
                @foreach($report['branches'] as $row)
                    <tr>
                        <td>{{ $row['branch']->code }} · {{ $row['branch']->name }}</td>
                        <td class="num">{{ $row['rentals'] }}</td>
                        <td class="num">{{ $eur($row['revenue']) }}</td>
                        <td class="num">{{ $row['fleet'] }}</td>
                        <td class="num">{{ $pct($row['occupancy']) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <p class="note">
            {{ __('Rentals are counted at their pickup branch in the period they start. Revenue = invoices issued in the period. Occupancy = rented days in the period / (fleet × days).') }}
        </p>

        <div class="footer">Segunda Marcha · {{ __('Generated on') }} {{ now()->format('d/m/Y H:i') }}</div>
    </div>
</body>
</html>
