# Core Architecture

## Current Baseline

The application is a Laravel 13 modular monolith with Inertia React pages.
Laravel remains the source of truth for routes, authentication, validation,
authorization, and persistence. React/Inertia owns the client-side page and
component experience.

## Backend Layout

```txt
app/
├── Http/Middleware/
└── Providers/

modules/
├── core/
├── lms/
```

Only cross-cutting Laravel bootstrapping stays in `app`. Domain code belongs in
`modules/{module}`.

Current module backend folders use this convention:

```txt
modules/{module}/
├── Actions/
├── DTOs/
├── Enums/
├── Exceptions/
├── Http/
│   ├── Controllers/
│   ├── Requests/
│   └── Resources/
├── Jobs/
├── Models/
├── Policies/
├── Providers/
├── Services/
├── Support/
├── lang/
└── routes/
```

Not every module needs every folder on day one. Architecture tests currently
verify the core folders and the absence of removed KG/PM folders.

## Service Providers and Routes

`bootstrap/providers.php` registers:

```php
App\Providers\AppServiceProvider::class,
Modules\Core\Providers\CoreServiceProvider::class,
```

`routes/web.php` is intentionally empty except for a comment. Module routes are
loaded by their service providers.

Route prefix rules:

| Module | Provider route prefix | Route name prefix |
|---|---|---|
| Core | none | app-level names such as `dashboard`, `profile.edit` |
| LMS | `lms` | `lms.` |
## Frontend Layout

```txt
resources/js/
├── modules/
│   ├── core/
│   ├── lms/
└── shared/
    ├── components/
    ├── hooks/
    ├── lib/
    └── types/
```

Inertia page resolution is module-aware:

- `lms/*` resolves to `resources/js/modules/lms/pages/*`.
- unprefixed names resolve through Core.

Shared UI primitives live under `resources/js/shared/components/ui`. Module
components stay under their module folder unless they are reusable across
modules.

## Wayfinder

Wayfinder generated files live in:

```txt
resources/js/actions/Modules/*
resources/js/routes/*
```

Frontend code should use generated route/action functions instead of hardcoded
URLs when connecting React/Inertia pages to Laravel routes.

## Queue and External Services

Queue-backed work belongs in module jobs with explicit retry policy and failure
hooks. External services must be hidden behind services/contracts, not called
directly from controllers.

## Testing Baseline

Architecture tests currently verify:

- module backend namespace and folder conventions;
- no legacy domain folders under `app`;
- core provider registration and absence of removed module providers;
- frontend module folders and shadcn aliases remain stable;
- removed KG/PM frontend folders remain absent.
