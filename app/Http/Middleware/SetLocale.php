<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Models\User;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        app()->setLocale($locale);
        $request->setLocale($locale);
        $request->setDefaultLocale($this->fallbackLocale());

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $user = $request->user();

        if ($user instanceof User && $this->isSupported($user->preferred_locale)) {
            return $user->preferred_locale;
        }

        $sessionLocale = $request->hasSession() ? $request->session()->get('locale') : null;

        if (is_string($sessionLocale) && $this->isSupported($sessionLocale)) {
            return $sessionLocale;
        }

        $cookieLocale = $request->cookie('locale');

        if (is_string($cookieLocale) && $this->isSupported($cookieLocale)) {
            return $cookieLocale;
        }

        $browserLocale = $this->preferredBrowserLocale($request);

        if ($browserLocale !== null && $this->isSupported($browserLocale)) {
            return $browserLocale;
        }

        $defaultLocale = config('app.locale');

        if (is_string($defaultLocale) && $this->isSupported($defaultLocale)) {
            return $defaultLocale;
        }

        return $this->fallbackLocale();
    }

    /**
     * @return list<string>
     */
    private function supportedLocales(): array
    {
        /** @var array<string, mixed> $locales */
        $locales = config('locales.supported', []);

        return array_values(array_filter(array_keys($locales), is_string(...)));
    }

    private function fallbackLocale(): string
    {
        $fallbackLocale = config('locales.fallback', 'en');

        return $this->isSupported($fallbackLocale) ? $fallbackLocale : 'en';
    }

    private function preferredBrowserLocale(Request $request): ?string
    {
        if (! $request->headers->has('Accept-Language')) {
            return null;
        }

        foreach ($request->getLanguages() as $language) {
            $locale = strtolower(str_replace('_', '-', $language));
            $primaryLocale = explode('-', $locale, 2)[0];

            if ($this->isSupported($locale)) {
                return $locale;
            }

            if ($this->isSupported($primaryLocale)) {
                return $primaryLocale;
            }
        }

        return null;
    }

    private function isSupported(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, $this->supportedLocales(), true);
    }
}
