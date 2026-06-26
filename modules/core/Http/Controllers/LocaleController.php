<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;
use Modules\Core\Models\User;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var array{locale: string} $validated */
        $validated = $request->validate([
            'locale' => ['required', Rule::in(array_keys(config('locales.supported', [])))],
        ]);

        $locale = $validated['locale'];

        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        Cookie::queue(cookie()->forever('locale', $locale));

        $user = $request->user();

        if ($user instanceof User && $user->preferred_locale !== $locale) {
            $user->forceFill(['preferred_locale' => $locale])->save();
        }

        return back();
    }
}
