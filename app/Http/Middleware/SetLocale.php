<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active language: session → user profile → system default.
 * Shares `$isRtl` / `$locale` with every view so layouts can switch to dir="rtl".
 */
class SetLocale
{
    public function __construct(protected SettingsService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? $this->settings->get('default_locale', config('app.locale'));

        if (! in_array($locale, User::SUPPORTED_LOCALES, true)) {
            $locale = config('app.fallback_locale', 'en');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        view()->share('locale', $locale);
        view()->share('isRtl', in_array($locale, User::RTL_LOCALES, true));

        return $next($request);
    }
}
