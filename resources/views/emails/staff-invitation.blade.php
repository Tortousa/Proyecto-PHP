<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('Welcome, :name!', ['name' => $user->name]) }}</h2>

    <p>{!! __('An administrator has created your staff account at :app.', ['app' => '<strong>' . e(config('app.name')) . '</strong>']) !!}</p>

    <p>
        {{ __('Role') }}: <strong>{{ $user->roleLabel() }}</strong>
        @if($user->branch)
            <br>{{ __('Branch') }}: <strong>{{ $user->branch->name }}</strong>
        @endif
    </p>

    <p>{{ __('To start, choose your password:') }}</p>

    <p style="margin: 24px 0;">
        <a href="{{ $url }}" style="background: #facc15; color: #111; padding: 12px 20px; border-radius: 8px; text-decoration: none; font-weight: bold;">
            {{ __('Choose my password') }}
        </a>
    </p>

    <p style="color: #888; font-size: 13px;">
        {{ __('The link expires in :minutes minutes. If it has expired, use "Forgot your password?" on the login page with this email address.', ['minutes' => $minutes]) }}
    </p>

</body>
</html>
