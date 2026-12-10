<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('Statistics report') }}</h2>

    <p>{{ __('Generated automatically on') }} <strong>{{ now()->format('d/m/Y H:i') }}</strong>.</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 400px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Total vehicles') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $total }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('In the catalogue') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $published }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Out of the catalogue') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $drafts }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Average daily rate (€)') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($avgPrice, 2, ',', '.') }} €</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Registered customers') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $users }}</td>
        </tr>
    </table>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        {{ __('This report is generated automatically every day at 08:00.') }}
    </p>

</body>
</html>
