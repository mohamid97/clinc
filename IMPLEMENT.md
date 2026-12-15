# IMPLEMENT.md

Work plan for the foundation modules. Follow the phases in order. Each phase ends with passing tests. Rules and conventions are in `AGENTS.md`; requirements are in `PRD.md`.

Project constraint: this project is backend-only and does not use Redis. Do not add Redis dependencies or configuration.

## Phase 0: Project setup

- [ ] Confirm PHP 8.3+ and a fresh Laravel 13 app with MySQL configured; Redis is not used.
- [ ] `composer require internachi/modular`, publish its config, set the module namespace (default `Modules\`).
- [ ] `php artisan install:api` (Sanctum).
- [ ] `composer require spatie/laravel-permission` (v8). Publish config and migrations.
- [ ] **Before migrating**, in `config/permission.php` set `'teams' => true` and `'team_foreign_key' => 'clinic_id'`. Then migrate.
- [ ] Set up Pint, and tests (Pest or PHPUnit, one only).
- [ ] CI: run Pint and tests.

Done when: app boots, `php artisan modules:list` works, migrations run clean.

## Phase 1: `users` module

 
- [x] `php artisan make:module users`.
- [x] Move or create the `User` model in the module (uses `HasRoles` from Spatie, the one allowed exception).
- [x] Migration: `users` (id, name, email unique, phone, password, is_active, is_system_owner, last_login_at, soft deletes).
- [x] Idempotent system-owner seeder with credentials supplied by environment configuration.
- [x] Actions: `RegisterUser`, `LoginUser`, `LogoutUser`, `UpdateProfile`, `ChangePassword`, `DeactivateUser`.
- [x] Endpoints, Form Requests, API Resources for the actions above.
- [x] Point `config/auth.php` user provider at the module's `User`.
- [x] Factory and tests.

Tests: register, login, logout, deactivated user cannot log in, password never in responses.
Done when: all Phase 1 tests pass and the module has no dependency on any other module.

## Phase 2: `clinics` module

- [x] `php artisan make:module clinics`.
- [x] Migration: `clinics` (id, owner_id, name, settings json, timestamps).
- [x] Model `Clinic`, action `CreateClinic` (dispatches `ClinicCreated` event with `clinic_id` and `owner_id`).
- [x] Contract `Contracts/ClinicLookup` for other modules (find clinic, check owner).
- [x] Endpoints: create, list mine (owned), show, update.
- [x] Tests: owner is set correctly, event dispatched, only owner can update.

Done when: a user can create a clinic and the `ClinicCreated` event fires.

## Phase 3: `access` module

### 3a. Membership and context
- [x] `php artisan make:module access`.
- [x] Migration: `clinic_user` (clinic_id, user_id, status, joined_at, unique clinic_id+user_id).
- [x] Actions: `AttachMember`, `DetachMember`, `SuspendMember`.
- [x] Middleware `EnsureClinicContext`: resolve clinic (route or `X-Clinic-Id`), verify owner or active member, `setPermissionsTeamId`, bind clinic. Register it **before** `SubstituteBindings` in the priority list.
- [x] Trait `BelongsToClinic` (global scope + auto-fill `clinic_id`).

### 3b. Roles and permissions
- [x] `PermissionCatalog` service and the `access:sync-permissions` command (idempotent).
- [x] `Support/Permissions.php` enums for `users` and `access` (for example `staff.view`, `staff.manage`, `roles.view`, `roles.manage`).
- [x] Default role templates (Doctor, Secretary, Nurse, Accountant) as config or a class.
- [x] Listener on `ClinicCreated`: clone empty-permission default roles into the new clinic. Owners are not added to `clinic_user` or assigned a role.
- [x] `Gate::before`: owner of the active clinic passes every permission check.
- [x] Actions: `CreateRole`, `UpdateRolePermissions`, `AssignRole`, `RemoveRole`.
- [x] Endpoints for staff (members) and roles, protected by permissions, not role names.

### 3c. Tests (must cover every PRD scenario)
- [x] Owner passes any check in owned clinic without a role.
- [x] Secretary in clinic A is rejected on clinic B.
- [x] Secretary in both clinics gets the role assigned in each, independently.
- [x] Member without permission gets 403; with permission gets 200.
- [x] Suspended or removed member loses access immediately.
- [x] Changing role permissions applies on the next request.
- [x] Cross-clinic data leak test on a sample clinic-owned model.
- [x] Switching clinic in the same test resets cached roles on the user.

Done when: all scenarios in PRD section 4 are covered by passing tests.

## Phase 4: Hardening before the next module

- [x] Run the whole suite and Pint; fix findings.
- [x] Check no module imports another module's internals (only `Contracts` and `Events`).
- [x] Seeder with fake data: one owner with two clinics, a secretary on both, a doctor on one.


## Next modules (not started)

1. `patients`
2. `appointments` (doctor schedules attach to the membership)
3. `visits` (exam, diagnosis, prescription)
4. `labs`
5. `billing`

Each new module follows the same recipe: `make:module`, declare its `Permissions` enum, register it with the catalog, use `BelongsToClinic` on clinic-owned models, add feature tests including cross-clinic access.
