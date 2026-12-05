<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('workspace-home.title') }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/vazir/vazir.css') }}">
    <style>
        body { box-sizing: border-box; margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 1.25rem; background: #f7f5f1; color: #242424; font-family: Vazir, system-ui, sans-serif; }
        main { box-sizing: border-box; width: min(100%, 30rem); padding: 2rem; background: #fff; border: 1px solid #e5dfd5; border-radius: 1rem; }
        img { display: block; width: 7rem; max-width: 100%; margin-bottom: 1rem; }
        h1 { margin: 0 0 .75rem; font-size: 1.5rem; }
        p { line-height: 1.7; margin: 0 0 1.25rem; }
        a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 .9rem; border-radius: .5rem; background: #a71938; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <img src="{{ asset('brand/farzad-tile-logo-light.png') }}" alt="">
    <h1>{{ __('workspace-home.title') }}</h1>
    <p>{{ __('workspace-home.description') }}</p>
    @auth
        <a href="{{ route('panel-switch') }}">{{ __('Panel selection') }}</a>
    @else
        <a href="{{ route('filament.admin.auth.login') }}">{{ __('workspace-home.sign_in') }}</a>
    @endauth
</main>
</body>
</html>
