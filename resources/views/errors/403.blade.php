<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ __('filament-panels::layout.direction') ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — {{ __('Unauthorized') }} | {{ __('Farzad Tile Factory') }}</title>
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
            --primary-soft: #fde8eb;
            --shadow: 0 1px 2px rgba(42,42,42,.04), 0 8px 24px rgba(42,42,42,.07);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(135deg, #fff6f7 0%, var(--bg) 45%, #fdecee 100%);
            color: var(--text);
            font-family: Vazir, Tahoma, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background: var(--surface);
            border: 1px solid #fecdd3;
            border-radius: 18px;
            box-shadow: var(--shadow);
            padding: 40px 32px;
            text-align: center;
        }
        .mark {
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            border-radius: 16px;
            background: var(--primary-soft);
            color: var(--primary-dark);
            display: grid;
            place-items: center;
        }
        .mark svg { width: 30px; height: 30px; }
        .code { font-size: 64px; font-weight: 800; line-height: 1; color: var(--primary); margin-bottom: 12px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        p { color: var(--muted); font-size: 13px; line-height: 1.8; margin: 0 0 26px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            border: 1px solid transparent; border-radius: 10px;
            padding: 10px 18px; font: inherit; font-size: 13px; font-weight: 700;
            cursor: pointer; text-decoration: none; transition: all .15s;
        }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(236,52,78,.25); }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { background: #fff; color: var(--text); border-color: var(--border); }
        .btn-secondary:hover { background: var(--bg); border-color: var(--primary); }
        .btn-ghost { background: var(--primary-soft); color: var(--primary-dark); }
        .btn-ghost:hover { background: #ffe4e6; }
        .foot { margin-top: 26px; color: var(--muted); font-size: 11px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="mark">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="10" width="16" height="11" rx="2"/>
                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                <path d="m4 4 16 16"/>
            </svg>
        </div>

        <div class="code">403</div>
        <h1>{{ __('Unauthorized') }}</h1>
        <p>متأسفانه شما اجازه دسترسی به این پنل را ندارید. لطفاً پنل مربوط به نقش خود را انتخاب کنید یا با مدیر سیستم تماس بگیرید.</p>

        <div class="actions">
            <a class="btn btn-primary" href="{{ route('panel-switch') }}">انتخاب پنل</a>
            <a class="btn btn-secondary" href="javascript:history.back()">بازگشت به صفحه قبل</a>
            @auth
                <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
                    @csrf
                    <button class="btn btn-ghost" type="submit">خروج و ورود مجدد</button>
                </form>
            @endauth
        </div>

        <div class="foot">کارخانه کاشی فرزاد · سامانه عملیات کارخانه</div>
    </div>
</body>
</html>
