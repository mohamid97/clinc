# Clinic ERP agent instructions

> Project constraint: This project is backend-only and does not use Redis. Do not add Redis dependencies or configuration.

## Project

Clinic ERP. Laravel 13, PHP 8.3+, MySQL. Modular monolith. One deploy, many modules.

## Stack and packages

| Concern | Choice |
|---------|--------|
| Modules | `internachi/modular` (`app-modules/`) |
| Roles and permissions | `spatie/laravel-permission` v8 with Teams enabled; team key is `clinic_id` |
| Auth (API) | Laravel Sanctum |
| Tests | PHPUnit only; do not mix test frameworks |

Do not add another permission or module package. Ask first if you think one is needed.

## Module layout

```
app-modules/
  users/
  clinics/
  access/
```

Each module is a Composer path package with its own `src/`, `routes/`, `database/migrations`, `database/factories`, and `tests/`.

Create modules and classes with `php artisan make:module` and `--module=<name>` on `make:` commands. Do not hand-create module scaffolding.

## Boundary rules

1. Modules depend on other modules only through `Contracts/` and `Events/`.
2. Never import another module's Actions, Controllers, or internals.
3. No Eloquent relations across modules except `User` uses Spatie's `HasRoles` trait.
4. Cross-module foreign keys are plain indexed columns.
5. Dependency direction: `users` has no dependencies; `clinics` depends on `users`; `access` depends on `users` and `clinics`.
6. Business logic lives in Actions, not controllers or models.

## Authorization model

- Permissions belong to a user inside a clinic.
- Spatie Teams must use `teams => true` and `team_foreign_key => clinic_id`.
- Roles are per clinic. Default role templates are cloned for each clinic.
- Permissions are global rows; roles and assignments are clinic-scoped.
- `clinic_user` stores membership and status, never a role.
- The single seeded system owner has global access across modules and clinics; they do not need a clinic membership or role.
- The system owner creates clinics and employee accounts; employee permissions are assigned per clinic.
- Every request touching clinic data must set the Spatie team ID for the active clinic.

## Permission and data rules

- Permission names use lowercase `resource.action`, such as `appointments.create`.
- Modules declare permissions in backed string enums under `Support/Permissions.php`.
- The catalog sync command must be idempotent.
- Never check roles in code; check permissions.
- Clinic-owned models use `BelongsToClinic`.
- Never query clinic data without clinic scoping unless explicitly tested and commented.

## Coding standards

- `declare(strict_types=1);` in every PHP file.
- Typed properties and return types everywhere.
- Form Requests for validation, API Resources for output.
- Policies for model-level rules and Gates or permissions for action-level rules.
- Migrations use bigint IDs, explicit indexes, and foreign keys only within a module.
- Run `vendor/bin/pint` before finishing.

## Testing requirements

- Every endpoint has feature tests for unauthenticated, non-member, member without permission, member with permission, and owner cases.
- Every module with clinic-owned data has cross-clinic leak tests.
- Tests that switch clinics reset the team ID and cached roles.
- Do not mark work done unless tests run and pass.

## Workflow rules

- Work one module and one phase at a time, following `IMPLEMENT.md`.
- Before adding a table or permission, verify it does not already exist.
- Keep changes small and reviewable.
- Ask before inventing an ambiguous product decision.
- Never commit secrets, `.env`, or real user data.
