<?php

namespace App\Support;

/**
 * Build locale-aware auth URLs. In prefix mode, the non-default locale serves
 * auth screens under its own segment (e.g. /vi/login); the default locale keeps
 * the core unprefixed routes.
 */
class AuthRoutes
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function url(string $route, array $parameters = []): string
    {
        $locale = app()->getLocale();
        $defaultLocale = (string) setting('language', config('translatable.fallback_locale', 'en'));

        if (setting('multiple_language', 'none') === 'prefix' && $locale !== $defaultLocale) {
            return route('frontend.locale.'.$route, array_merge(['locale' => $locale], $parameters));
        }

        return route($route, $parameters);
    }
}
