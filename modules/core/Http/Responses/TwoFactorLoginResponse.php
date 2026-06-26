<?php

namespace Modules\Core\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\User;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : $this->redirectResponse($request);
    }

    private function redirectResponse(Request $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->isOperationalUser($user)) {
            return redirect()->intended(Fortify::redirects('login'));
        }

        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $this->isLmsUrl($intended)) {
            return redirect()->to($intended);
        }

        return redirect()->to($this->operationalHome($user));
    }

    private function isOperationalUser(User $user): bool
    {
        return $user->hasAnyRole([Role::Manager->value, Role::Staff->value])
            && ! $user->hasAnyRole([Role::SuperAdmin->value, Role::CompanyAdmin->value]);
    }

    private function isLmsUrl(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && ($path === '/lms' || str_starts_with($path, '/lms/'));
    }

    private function operationalHome(User $user): string
    {
        if ($user->can(Permission::LmsDashboardView->value)) {
            return route('lms.dashboard', absolute: false);
        }

        return route('lms.student.home', absolute: false);
    }
}
