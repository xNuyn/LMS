# Parallel Module Development Guide

## Purpose

This guide is the handoff contract for teams building a new module, such as
CRM, HCM, Finance, or Procurement, in a parallel Laravel/Inertia React source.
The goal is to let another team move independently while keeping the code shape
close enough to this repository that integration does not require a large
refactor.

Use this document with:

- `docs/Core/Architecture.md`
- `docs/Core/Data-RBAC-Audit.md`
- `docs/Core/Module-Conventions.md`

When this guide conflicts with source code, the current source code wins.

## Required Stack

The parallel source must stay on the same major stack:

| Area | Required baseline |
|---|---|
| Backend | Laravel 13, PHP 8.4-compatible code style |
| Auth | Fortify for authentication |
| SPA bridge | Inertia Laravel v3 |
| Frontend | React 19, TypeScript, Inertia React v3 |
| Styling | Tailwind CSS v4 and existing shadcn/shared UI conventions |
| Routes in React | Laravel Wayfinder generated route/action helpers |
| Tests | Pest v4 |
| Formatting | Pint for PHP, Prettier and ESLint for frontend |

Do not introduce a second auth stack, frontend router, design system, or API
client unless an ADR has been approved before implementation. Browser CRUD and
admin screens should use Laravel web routes with Inertia props, not JSON APIs
created only to hydrate React pages.

## Module Contract

Every new module must define this contract before code starts:

| Field | Example for CRM | Rule |
|---|---|---|
| Module key | `crm` | Lowercase, short, unique |
| PHP namespace | `Modules\CRM` | TitleCase module segment |
| Backend path | `modules/crm` | Domain code lives outside `app` |
| Frontend path | `resources/js/modules/crm` | Inertia pages and module components |
| Route prefix | `/crm` | Same as module key unless Core owns the route |
| Route name prefix | `crm.` | Required for Wayfinder and i18n mapping |
| Table prefix | `crm_` | Required for module-owned tables |
| Docs path | `docs/CRM` | Product scope, ADRs, requirements |

HCM would use the same pattern with `hcm`, `Modules\HCM`, `/hcm`,
`hcm.`, and `hcm_`.

## Backend Layout

Create the standard backend module shape:

```txt
modules/{key}/
|-- Actions/
|-- DTOs/
|-- Enums/
|-- Exceptions/
|-- Http/
|   |-- Controllers/
|   |-- Requests/
|   `-- Resources/
|-- Jobs/
|-- Models/
|-- Policies/
|-- Providers/
|-- Services/
|   `-- Audit/
|-- Support/
|-- lang/
|   |-- en/
|   |-- ja/
|   `-- vi/
`-- routes/
    |-- api.php (optional)
    `-- web.php
```

Not every folder needs production code on day one, but keep the folder
boundaries stable. Use `.gitkeep` for intentionally empty folders.

## Provider and Route Loading

Each module owns its provider:

```php
namespace Modules\CRM\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CRMServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'crm');

        Route::middleware(['web', 'auth', 'verified'])
            ->prefix('crm')
            ->name('crm.')
            ->group(__DIR__.'/../routes/web.php');

        // Load API routes only when the module exposes an approved JSON
        // surface for external clients, mobile clients, webhooks or
        // standalone async workflows.
    }
}
```

Integration points in this repository:

- Add `Modules\CRM\Providers\CRMServiceProvider::class` to
  `bootstrap/providers.php`.
- Add PSR-4 autoload mapping in `composer.json`:
  `"Modules\\CRM\\": "modules/crm/"`.
- Add factory guessing rules in `app/Providers/AppServiceProvider.php` if the
  module has Eloquent models and factories.
- Keep root `routes/web.php` empty. Module routes are loaded by providers.

## Controllers, Requests, Services, and Resources

Controllers must stay thin. They should authorize through form requests or
policies, call services/actions for business work, and return Inertia responses
or redirects.

Expected flow:

```txt
Route -> FormRequest -> Controller -> Service/Action -> Model/Resource -> Inertia page
```

Rules:

- Use Form Request classes for validation and authorization.
- Put query building, pagination, mutations, and transactions in services or
  actions, not controllers.
- Use Eloquent API Resources when shaping structured data for React or APIs.
- Use DTOs for validated filters or command-style payloads when arrays become
  ambiguous.
- Use explicit return types and typed constructor dependencies.
- Use PHP backed enums for module states.

## Models and Database

Module-owned tables must use the module prefix:

```txt
crm_accounts
crm_contacts
crm_deals
hcm_employees
hcm_leave_requests
```

Model rules:

- Place models in `modules/{key}/Models`.
- Use explicit `$table` when Laravel's default table name is not enough.
- Use `#[Fillable([...])]` or a deliberate guarded strategy.
- Use `casts()` for enums, dates, JSON arrays, booleans, and integers.
- Add `company_id` directly on records that need tenant scoping or policy
  checks.
- Reuse `Modules\Core\Models\Concerns\BelongsToCompany` for company-owned
  records.
- Prefer UUIDs where current modules use UUIDs.

Migration rules:

- Create migrations with Artisan.
- Put indexes on `company_id`, foreign keys, status columns, and common filters
  in the first migration.
- Do not rename shared Core tables or reuse another module's table prefix.
- Keep factories in `database/factories/{MODULE}` and seeders in
  `database/seeders` unless the main app adopts a new convention.

## Company Scope, RBAC, and Policies

Core owns companies, users, roles, and global permissions. New modules must not
create a separate user, company, role, or permission system.

Implementation rules:

- Use `Modules\Core\Models\User` and `Modules\Core\Models\Company`.
- Add new global permissions to `Modules\Core\Enums\Permission` and seed them
  through `database/seeders/RolePermissionSeeder.php`.
- Add policies for every user-facing model.
- Policy checks must include company scope before module-specific rules.
- Frontend `can` props may hide actions, but Laravel policies remain the
  security boundary.
- For project-related modules, define the project membership model inside that
  module and document the table prefix before implementation.

## Audit and Logging

Do not use `Log::` directly in module code. Existing architecture tests expect
modules to use common logging wrappers.

Pattern:

- Use `Modules\Core\Services\Audit\AuditLogger` for foundation-level events.
- Add a module wrapper such as `Modules\CRM\Services\Audit\CRMAuditLogger`.
- Include `module`, `event`, actor id, company id, subject id, and relevant
  state changes in audit context.
- Do not create a separate audit schema without an ADR covering retention,
  indexing, and query requirements.

## Frontend Layout

Create the same frontend module shape:

```txt
resources/js/modules/{key}/
|-- components/
|-- layouts/
|-- pages/
|-- navigation.ts
`-- types.ts
```

Rules:

- Inertia pages live under `resources/js/modules/{key}/pages`.
- Module-only components live under `resources/js/modules/{key}/components`.
- Cross-module reusable UI must live under `resources/js/shared`.
- Use shared shadcn UI primitives from `@/shared/components/ui/*`.
- Use `@/*` imports, not deep relative paths across modules.
- Use `lucide-react` or the existing icon library already used in nearby code.
- Use `useTranslation()` and module translation files instead of hardcoded UI
  copy for production screens.

Integration points in this repository:

- Add the module glob to `resources/js/app.tsx`:
  `./modules/crm/pages/**/*.tsx`.
- Add the module page prefix resolver:
  `crm/* -> ./modules/crm/pages/*`.
- Add the module key to `resources/js/shared/navigation/sidebar.ts`.
- Add `resources/js/modules/crm/navigation.ts`.
- Register routes in the module registry and sidebar composition used by the
  current shell.

## Inertia Page Naming

Module routes should render namespaced pages:

```php
return Inertia::render('crm/accounts/index', $pageData);
```

This must resolve to:

```txt
resources/js/modules/crm/pages/accounts/index.tsx
```

Do not create `resources/js/pages`, `resources/js/Pages`, or another root page
folder. Architecture tests explicitly protect the current module layout.

## Wayfinder Rules

React code must use generated Wayfinder helpers instead of hardcoded endpoint
strings:

```ts
import { index as accountsIndex } from '@/routes/crm/accounts';
import { store as accountStore } from '@/routes/crm/accounts';

router.get(accountsIndex.url({ query: filters }));
form.post(accountStore().url);
```

After route changes, run:

```bash
php artisan wayfinder:generate --no-interaction
```

The Vite plugin currently runs Wayfinder generation, but teams should still know
the explicit command for CI and integration troubleshooting.

## Translations

Module translations must live inside the module:

```txt
modules/crm/lang/en/accounts.php
modules/crm/lang/ja/accounts.php
modules/crm/lang/vi/accounts.php
```

Integration points:

- Add the module path to `config/locales.php` under `translation_modules`.
- Add route-to-translation mappings under `route_namespaces`.
- Keep translation keys scoped, for example `crm.accounts.index`.

React pages should call:

```ts
const { t } = useTranslation({ namespace: 'crm.accounts.index' });
```

## Navigation and Module Hub

Every module needs two navigation surfaces:

- Module hub card in `Modules\Core\Support\ModuleRegistry`.
- Sidebar entries in `resources/js/modules/{key}/navigation.ts`.

Navigation entries must use Wayfinder route helpers. Use permission fields on
items when the screen requires a global or module permission.

## API Rules

Prefer Inertia routes for browser screens and API routes for external clients,
mobile clients, webhooks, or standalone HTTP workflows. Do not add API routes
just because a React page needs data; send that data through Inertia page props
from the web controller/service.

API routes should:

- live in `modules/{key}/routes/api.php`;
- use `/api/v1/{key}` as the URL prefix;
- use `api.v1.{key}.` as the route name prefix;
- return resources, not raw Eloquent models;
- keep validation in Form Requests;
- include policy coverage in tests.

## Tests Required Before Handoff

The parallel team must include tests with the module PR or integration branch:

- Feature tests for dashboard or first user-facing page.
- Feature tests for CRUD or primary workflow.
- Policy tests for each user-facing model.
- Form Request validation tests for write actions.
- Factory coverage for each Eloquent model.
- API tests if the module exposes API routes.
- Frontend type/lint/build checks.
- Architecture test updates for new backend and frontend folders.

Minimum commands before handoff:

```bash
vendor/bin/pint --format agent
php artisan test --compact
pnpm lint:check
pnpm types:check
pnpm build
```

Run narrower test filters during development, but the integration handoff must
prove the full module baseline.

## Integration Checklist

Before merging a parallel module back into this repository, verify:

- `composer.json` has the module PSR-4 namespace.
- `bootstrap/providers.php` registers the module provider.
- `app/Providers/AppServiceProvider.php` resolves module factories if needed.
- `config/locales.php` includes the module translation path and route mappings.
- `Modules\Core\Support\ModuleRegistry` includes the module hub entry.
- `resources/js/app.tsx` resolves the module page prefix.
- `resources/js/shared/navigation/sidebar.ts` knows the module key and URL
  prefix.
- `resources/js/modules/{key}/navigation.ts` exists.
- Wayfinder files were regenerated.
- Permissions were added to Core enum and seeder when needed.
- Policies are registered in the module provider.
- Migrations use the module table prefix and include indexes.
- Factories and seed data do not depend on local-only ids.
- Tests cover routes, policies, validation, and the first UI workflow.
- No domain code was added under `app` except cross-cutting middleware or
  providers.
- No duplicate shared UI, auth, company, role, or permission framework was
  introduced.

## Handoff Package

The module team should deliver:

- source code under `modules/{key}` and `resources/js/modules/{key}`;
- migrations, factories, seeders, and tests;
- updated Wayfinder generated files;
- `docs/{MODULE}/README.md` with implemented scope, route list, table list,
  permissions, and known gaps;
- ADRs for any deliberate deviation from Core documents;
- screenshots or short screen recordings for the primary browser workflows;
- exact verification commands and results.

## CRM Skeleton Example

```txt
modules/crm/
|-- Enums/AccountStatus.php
|-- Http/Controllers/AccountController.php
|-- Http/Requests/Accounts/StoreAccountRequest.php
|-- Http/Resources/AccountResource.php
|-- Models/Account.php
|-- Policies/AccountPolicy.php
|-- Providers/CRMServiceProvider.php
|-- Services/Account/AccountIndexService.php
|-- Services/Account/AccountMutationService.php
|-- Services/Audit/CRMAuditLogger.php
|-- lang/en/accounts/index.php
|-- lang/ja/accounts/index.php
|-- lang/vi/accounts/index.php
`-- routes/web.php

resources/js/modules/crm/
|-- components/account-form.tsx
|-- navigation.ts
|-- pages/accounts/index.tsx
|-- pages/accounts/create.tsx
|-- pages/accounts/edit.tsx
`-- types.ts
```

Route names:

```txt
crm.dashboard
crm.accounts.index
crm.accounts.create
crm.accounts.store
crm.accounts.edit
crm.accounts.update
crm.accounts.destroy
```

Table names:

```txt
crm_accounts
crm_contacts
crm_deals
crm_activities
```

Permission names:

```txt
crm.account.view
crm.account.create
crm.account.update
crm.account.delete
```

## HCM Skeleton Example

```txt
modules/hcm/
|-- Enums/EmployeeStatus.php
|-- Http/Controllers/EmployeeController.php
|-- Http/Requests/Employees/StoreEmployeeRequest.php
|-- Http/Resources/EmployeeResource.php
|-- Models/Employee.php
|-- Policies/EmployeePolicy.php
|-- Providers/HCMServiceProvider.php
|-- Services/Employee/EmployeeIndexService.php
|-- Services/Employee/EmployeeMutationService.php
|-- Services/Audit/HCMAuditLogger.php
`-- routes/web.php

resources/js/modules/hcm/
|-- components/employee-form.tsx
|-- navigation.ts
|-- pages/employees/index.tsx
|-- pages/employees/create.tsx
|-- pages/employees/edit.tsx
`-- types.ts
```

Table names:

```txt
hcm_employees
hcm_departments
hcm_positions
hcm_leave_requests
```

Permission names:

```txt
hcm.employee.view
hcm.employee.create
hcm.employee.update
hcm.employee.delete
```

## Non-Negotiables

- Do not place domain controllers, models, services, DTOs, or enums under
  `app`.
- Do not create a second `resources/js/pages` root.
- Do not hardcode frontend URLs when Wayfinder can generate them.
- Do not bypass Laravel policies because the frontend hides a button.
- Do not fork Core identity, tenant, RBAC, audit, translation, or UI systems.
- Do not change dependencies without prior approval.
