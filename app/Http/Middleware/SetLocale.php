<?php

namespace App\Http\Middleware;

use App\Support\SupportedLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $preferredLocale = $request->user()?->preferred_locale;
        $locale = $preferredLocale ?: $request->session()->get('locale', config('app.locale'));

        $locale = SupportedLocale::normalize($locale) ?? config('app.fallback_locale', 'en');

        App::setLocale(SupportedLocale::contains($locale) ? $locale : 'en');

        return $next($request);
    }
}
