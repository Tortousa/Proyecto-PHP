<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>{{ __('Welcome, :name!', ['name' => $user->name]) }}</h2>

    <p>{!! __('Your account at :app has been created successfully.', ['app' => '<strong>' . e(config('app.name')) . '</strong>']) !!}</p>

    <p>{{ __('You can now book vehicles at our branches and save your favourites.') }}</p>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        {{ __('If you did not sign up, ignore this message.') }}
    </p>

</body>
</html>
