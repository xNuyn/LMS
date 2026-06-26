<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;

beforeEach(function (): void {
    Route::middleware('web')->get('/_testing/company-context', function (Request $request, CompanyContext $context) {
        return response()->json([
            'context_company_id' => $context->id(),
            'log_company_id' => Context::get('company_id'),
            'log_user_id' => Context::get('user_id'),
            'request_company_id' => $request->attributes->get('currentCompanyId'),
        ]);
    });
});

test('guest requests have no company context', function () {
    $this->getJson('/_testing/company-context')
        ->assertSuccessful()
        ->assertJson([
            'context_company_id' => null,
            'log_company_id' => null,
            'log_user_id' => null,
            'request_company_id' => null,
        ]);
});

test('authenticated requests receive the users company context', function () {
    $company = Company::factory()->create();
    $user = User::factory()->for($company)->create();

    $this->actingAs($user)
        ->getJson('/_testing/company-context')
        ->assertSuccessful()
        ->assertJson([
            'context_company_id' => $company->id,
            'log_company_id' => $company->id,
            'log_user_id' => $user->id,
            'request_company_id' => $company->id,
        ]);
});
