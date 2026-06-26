# Module Conventions

## Adding a Module

Create a module only when it has a clear product boundary, route prefix, table
prefix, and ownership model. A module must not duplicate Core responsibilities.

Minimum module checklist:

- backend namespace under `modules/{key}`;
- service provider registered in `bootstrap/providers.php`;
- route file under `modules/{key}/routes`;
- frontend folder under `resources/js/modules/{key}`;
- navigation registration through Core module registry or shared navigation;
- table prefix decided before migrations;
- policies for user-facing models;
- docs under `docs/{MODULE}`;
- tests for routes, policies, source structure, and the first user-facing page.

## Naming

| Item | Convention |
|---|---|
| Module key | lower-case short key such as `lms` |
| PHP namespace | `Modules\{TitleCase}` |
| Backend folder | `modules/{key}` |
| Frontend folder | `resources/js/modules/{key}` |
| Route prefix | `/{key}` unless Core-owned |
| Route name prefix | `{key}.` |
| Table prefix | `{key}_` for module-owned tables |
| Docs folder | `docs/{UPPERCASE_KEY}` |

## Backend Rules

- Controllers stay thin and delegate business operations to actions/services.
- Form requests own validation for write actions.
- Policies own authorization.
- Jobs define retry policy and `failed()` hooks.
- External API clients live behind services/contracts.
- Module models use explicit table names when the table prefix does not match
  Laravel's default pluralization.

## Frontend Rules

- Pages live under `resources/js/modules/{key}/pages`.
- Module components live under `resources/js/modules/{key}/components`.
- Cross-module reusable UI lives under `resources/js/shared`.
- Use Wayfinder generated actions/routes for Laravel endpoints.
- Avoid introducing a second design system beside the existing shadcn/shared UI
  baseline.

## Documentation Rules

Module docs should separate:

- implemented source baseline;
- target MVP;
- future backlog.

When a document names tables or routes, it must state whether the name is
current source or future target. Removed KG/PM names must not be treated as
current source.

## Mockup Rules

Static mockups in `public/mockups` must:

- open directly from the filesystem;
- include `OpenDev Intranet Mockups`;
- include `@ 2026 OpenDev`;
- keep module mockup filenames prefixed with the module key;
- use module-specific labels for module screens.
