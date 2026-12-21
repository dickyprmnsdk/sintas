<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Languages the interface is translated into.
     *
     * @var list<string>
     */
    public const SUPPORTED_LOCALES = ['id', 'en'];

    /**
     * Apply the language chosen in the "locale" cookie, falling back to the
     * application default, so server messages (validation, auth) match the UI.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale');

        if (is_string($locale) && in_array($locale, self::SUPPORTED_LOCALES, true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
