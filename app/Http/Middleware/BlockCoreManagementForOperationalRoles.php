<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Enums\Role;
use Modules\Core\Models\User;
use Symfony\Component\HttpFoundation\Response;

class BlockCoreManagementForOperationalRoles
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user instanceof User
            && $user->hasAnyRole([Role::Manager->value, Role::Staff->value])
            && ! $user->hasAnyRole([Role::SuperAdmin->value, Role::CompanyAdmin->value])
        ) {
            abort(403);
        }

        return $next($request);
    }
}
