# Core Data, RBAC, and Audit Baseline

## Tenant Scope

The application is company-scoped. Core identity tables are:

```txt
companies
users
```

Domain records should store `company_id` directly when they are queried by
company or when policy checks need a fast scope.

## Global Roles and Permissions

Global roles are backed by Spatie Permission and seeded from Core enums:

```txt
super_admin
company_admin
manager
staff
```

Global permissions use broad domains:

```txt
company.*
users.*
```

Module docs may define richer target permission matrices, but implementation
must either map them to `Modules\Core\Enums\Permission` or introduce new enum
cases with seed updates and policy tests.

## Authorization Layers

Every sensitive action should pass these layers:

1. authenticated and, where required, verified user;
2. company scope;
3. global role/permission;
4. module-specific policy when a module adds domain resources;
5. resource state checks such as archived, deleted, or processing.

Frontend permission props may hide actions, but Laravel policies remain the
security boundary.

## Audit Baseline

Core already has an `AuditLogger` service for foundation-level events.

Future audit persistence tables should be shared or explicitly scoped by module.
Do not create independent audit schemas per module unless an ADR defines the
retention, indexing, and query model.

## Data Naming Rule

Future module-owned tables should use a short module prefix such as `lms_`.

Shared Core tables do not need a module prefix when they represent platform
identity or framework-level infrastructure.
