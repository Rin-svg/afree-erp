<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Afree\Base\Identity\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = config('app.available_locales', ['fr', 'en']);
        $locale = $request->session()->get('locale');

        if (! is_string($locale) || ! in_array($locale, $supportedLocales, true)) {
            $user = $request->user();
            $locale = $user instanceof User && is_string($user->locale)
                ? $user->locale
                : null;
        }

        if (! is_string($locale) || ! in_array($locale, $supportedLocales, true)) {
            $user = $request->user();
            $organizationLocale = $user instanceof User
                ? DB::table('base_organizations')->where('id', $user->organization_id)->value('locale')
                : null;
            $locale = is_string($organizationLocale) && in_array($organizationLocale, $supportedLocales, true)
                ? $organizationLocale
                : config('app.locale');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
