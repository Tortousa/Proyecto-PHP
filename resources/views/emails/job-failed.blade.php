<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('A delivery has failed') }}</h2>

    <p>{!! __('The job :job could not be completed after using up its retries.', ['job' => '<strong>' . e($job) . '</strong>']) !!}</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 520px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('What it was sending') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $context }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">{{ __('Error') }}</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $error }}</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">
        {{ __('You can retry or discard it from the admin panel, under Failed deliveries.') }}
    </p>

    <p style="margin-top: 20px;">
        <a href="{{ route('admin.users.index') }}" style="background: #facc15; color: #111; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">{{ __('Go to the panel') }}</a>
    </p>

</body>
</html>
