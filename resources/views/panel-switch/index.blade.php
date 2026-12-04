<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ __('filament-panels::layout.direction') ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Panel selection') }} — {{ __('Farzad Tile Factory') }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/vazir/vazir.css') }}">
    <style>
        :root {
            --bg: #f7f5f1;
            --surface: #fff;
            --border: #e5dfd5;
            --text: #2a2a2a;
            --muted: #68645f;
            --primary: #ec344e;
            --primary-dark: #c9263d;
            --shadow: 0 1px 2px rgba(42,42,42,.04), 0 8px 24px rgba(42,42,42,.07);
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font-family: Vazir, Tahoma, sans-serif; }
        .shell { max-width: 880px; margin: 0 auto; padding: 56px 24px; }
        .brand { display: flex; align-items: center; gap: 14px; margin-bottom: 36px; }
        .brand img { width: 52px; height: 52px; background: #fff; border-radius: 14px; padding: 5px; box-shadow: var(--shadow); }
        .brand strong { display: block; font-size: 19px; font-weight: 700; }
        .brand span { color: var(--muted); font-size: 12px; }
        h1 { font-size: 24px; margin: 0 0 6px; }
        .subtitle { color: var(--muted); font-size: 13px; margin-bottom: 28px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; }
        .panel-card { display: flex; flex-direction: column; gap: 10px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; box-shadow: var(--shadow); padding: 22px; text-decoration: none; color: inherit; transition: transform .15s, border-color .15s; }
        .panel-card:hover { transform: translateY(-2px); border-color: var(--primary); }
        .panel-card.locked { opacity: .55; pointer-events: none; }
        .icon { width: 44px; height: 44px; border-radius: 12px; background: #fde8eb; color: var(--primary-dark); display: grid; place-items: center; }
        .icon svg { width: 22px; height: 22px; }
        .panel-card strong { font-size: 15px; }
        .panel-card small { color: var(--muted); font-size: 11px; }
        .enter { color: var(--primary); font-size: 13px; font-weight: 700; }
        .locked .enter { color: var(--muted); }
        .footer { margin-top: 32px; display: flex; justify-content: space-between; align-items: center; color: var(--muted); font-size: 12px; }
        .logout { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 8px 14px; color: var(--text); font: inherit; cursor: pointer; }
    </style>
</head>
<body>
    <div class="shell">
        <div class="brand">
            <img src="{{ asset('brand/farzad-tile-logo-light.png') }}" alt="{{ __('Farzad Tile Factory') }}">
            <div>
                <strong>{{ __('Farzad Tile Factory') }}</strong>
                <span>سامانه عملیات کارخانه</span>
            </div>
        </div>

        <h1>{{ __('Panel selection') }}</h1>
        <p class="subtitle">{{ __('Hello') }}، {{ $userName }} — {{ __('Choose the panel you want to enter') }}</p>

        <div class="grid">
            @forelse ($panels as $panel)
                <a class="panel-card" href="{{ $panel['url'] }}">
                    <div class="icon">
                        @if ($panel['id'] === 'maintenance')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-3 3-3-3 3-3Z"/></svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        @endif
                    </div>
                    <strong>{{ $panel['name'] }}</strong>
                    <small>{{ $panel['factory'] }}</small>
                    <span class="enter">{{ __('Enter panel') }}</span>
                </a>
            @empty
                <p>{{ __('No access') }}</p>
            @endforelse
        </div>

        <div class="footer">
            <span>کارخانه کاشی فرزاد</span>
            <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
                @csrf
                <button class="logout" type="submit">{{ __('Log out') }}</button>
            </form>
        </div>
    </div>
    <x-impersonate::banner />
</body>
</html>
