<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyInterfaceLocale
{
    public const SUPPORTED = ['fa', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();
        $locale = $request->session()->get('interface_locale', $previous);
        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'fa');

        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
