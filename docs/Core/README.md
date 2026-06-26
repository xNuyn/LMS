# Core Documentation

## Purpose

Core documents define the baseline for the current core-only application shell.
They apply to `core` and every module added later.

## Core Documents

| Document | Purpose |
|---|---|
| `Architecture.md` | Laravel/Inertia module architecture and source layout |
| `Data-RBAC-Audit.md` | Company scoping, roles, permissions, project membership, audit |
| `Module-Conventions.md` | Rules for adding and documenting modules |
| `Parallel-Module-Development.md` | Handoff contract for teams building CRM/HCM-style modules in parallel |

## Current Modules

| Module | Backend namespace | Frontend path | Route prefix | Table prefix |
|---|---|---|---|---|
| Core | `Modules\Core` | `resources/js/modules/core` | none / app root | none for identity tables |

## Ownership Rules

- Core owns authentication, company context, global roles, global permissions, shared settings, base layout, shared UI primitives, module registry, and cross-module support services.
- Removed legacy KG and PM code must not be used as a source baseline for new modules.
- Setup docs own environment-specific services such as Redis, queues, and production runbooks.

## Decision Rule

If a module-specific document redefines a Core rule, create or update an ADR.
Do not silently fork architecture rules inside module docs.
