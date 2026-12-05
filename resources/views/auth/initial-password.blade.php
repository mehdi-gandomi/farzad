<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('initial-password.title') }}</title>
    <style>
        body { margin: 0; padding: 1.25rem; font-family: system-ui, sans-serif; background: #f7f5f1; color: #242424; }
        main { box-sizing: border-box; max-width: 29rem; margin: 7vh auto; padding: 1.5rem; border-radius: 0.75rem; background: #fff; }
        h1 { font-size: 1.5rem; margin-top: 0; }
        p { line-height: 1.65; }
        label, input { display: block; margin-block: 0.5rem; }
        input { box-sizing: border-box; width: 100%; padding: 0.65rem; border: 1px solid #8a8378; border-radius: 0.35rem; font: inherit; }
        button { margin-top: 0.65rem; padding: 0.65rem 1rem; border: 0; border-radius: 0.35rem; background: #a71938; color: #fff; font: inherit; cursor: pointer; }
        .later { display: inline-block; margin-inline-start: 1rem; color: #242424; }
        .errors { color: #961830; }
    </style>
</head>
<body>
<main>
    <h1>{{ __('initial-password.title') }}</h1>
    <p>{{ __('initial-password.help') }}</p>
    @if ($errors->any())
        <ul class="errors" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    <form method="post" action="{{ route('initial-password.update') }}">
        @csrf
        <label for="current_password">{{ __('initial-password.current') }}</label>
        <input id="current_password" name="current_password" type="password" dir="ltr" autocomplete="current-password" required>
        <label for="password">{{ __('initial-password.new') }}</label>
        <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password" minlength="12" required>
        <label for="password_confirmation">{{ __('initial-password.confirm') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" minlength="12" required>
        <button type="submit">{{ __('initial-password.submit') }}</button>
        <a class="later" href="{{ $continueUrl }}">{{ __('initial-password.later') }}</a>
    </form>
</main>
</body>
</html>
