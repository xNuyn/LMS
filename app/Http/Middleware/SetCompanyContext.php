<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Models\User;
use Modules\Core\Services\Logging\RequestLogContext;
use Modules\Core\Support\CompanyContext;
use Symfony\Component\HttpFoundation\Response;

class SetCompanyContext
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly RequestLogContext $logContext,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $user->loadMissing('company');

            $this->companyContext->set($user->company);
            $request->attributes->set('currentCompany', $user->company);
            $request->attributes->set('currentCompanyId', $user->company?->id);

            $this->logContext->setUser($user);
        } else {
            $this->logContext->setUser(null);
        }

        return $next($request);
    }
}
