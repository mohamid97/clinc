# PRD: Clinic ERP

Status: draft v0.1. Covers the project idea and the first two modules (Users, Access). Later modules are added as new sections.

## 1. Vision

A multi-clinic ERP, starting with clinic management. One doctor can own one or many clinics, and can add other doctors, secretaries and staff who work in one or more of those clinics with limited permissions. The system is built as a Laravel 13 modular monolith so new business modules (patients, appointments, visits, labs, billing, and later ERP areas) plug in without rewriting the foundation.

The first two modules are the foundation everything else depends on: who the user is (Users) and what they may do inside which clinic (Access).

## 2. Actors

| Actor | Description |
|-------|-------------|
| Owner | A user who owns one or more clinics. Has every permission inside the clinics they own. May also work in them as a doctor. |
| Doctor (employee) | Works in specific clinics assigned by the owner. Permissions come from a role. |
| Secretary | Handles bookings and follow-ups. Can be assigned to one or more clinics. |
| Other staff | Nurse, accountant, etc. Same model: user + clinic + role. |

## 3. Core concepts

- **User**: a person. Exists once, regardless of how many clinics they work in.
- **Clinic**: the scope (tenant) boundary. Every clinic-owned record carries `clinic_id`.
- **Membership**: a user belongs to a clinic (`clinic_user`), with a status (active, suspended).
- **Role**: a named set of permissions, defined per clinic.
- **Permission**: one allowed action, named `resource.action` (for example `appointments.create`).
- **Rule of thumb**: permissions are never granted to a user globally. They are granted to a user inside a clinic.

## 4. Scenarios the system must support

1. Owner with a single clinic, who is also the only doctor.
2. Owner with several clinics, working in all of them alone. Each clinic has its own working days.
3. Owner who adds other doctors to specific clinics only.
4. Owner who employs secretaries; one secretary may be assigned to one clinic or several.
5. The same person can have different roles in different clinics (secretary in A, nurse in B).
6. A user assigned to clinic A can never read or write clinic B data.

## 5. Module 1: Users

### Goal
Identity and authentication for every person using the system.

### Functional requirements
- Register/create user (name, email, phone, password).
- Authenticate (login, logout, token revoke). API-first with Sanctum (assumption, see open questions).
- Update profile and change password.
- Owner can invite or create an employee account, then attach it to clinics (done through Access).
- Deactivate a user without deleting history.
- A user has no role or permission column of their own. Authorization is not part of this module.

### Data (high level)
`users`: id, name, email (unique), phone, password, is_active, last_login_at, timestamps, soft deletes.

### Out of scope
Roles, permissions, clinic membership (Module 2).

### Acceptance criteria
- A user can be created, log in, log out, and be deactivated.
- A deactivated user cannot authenticate.
- Passwords are hashed; no secret appears in logs or API responses.

## 6. Module 2: Access (clinic scope, membership, roles, permissions)

### Goal
Decide who can do what, inside which clinic.

### Functional requirements
- **Clinics (minimal scope)**: create a clinic with an owner. Creating a clinic also creates its default roles.
- **Membership**: add or remove a user from a clinic; suspend a membership.
- **Roles per clinic**: default templates (Doctor, Secretary, Nurse, Accountant) cloned into each new clinic. The owner can edit permissions of a role and create custom roles.
- **Assign role**: a member gets one or more roles in a clinic.
- **Owner override**: the clinic owner passes every permission check in their own clinic.
- **Clinic context**: every authenticated request that touches clinic data carries the active clinic (route prefix or `X-Clinic-Id`). The system verifies membership before anything runs.
- **Permission catalog**: each module declares its own permissions; a sync command registers them in the database.
- **Data isolation**: clinic-owned models are scoped by `clinic_id` automatically.

### Data (high level)
- `clinics`: id, owner_id, name, settings, timestamps.
- `clinic_user`: clinic_id, user_id, status, joined_at. Unique (clinic_id, user_id).
- Roles, permissions, and role assignments use the permission package tables, with `clinic_id` as the team key.
- Owner-as-doctor: when an owner says they work in the clinic, they are also added to `clinic_user` and given the Doctor role, so doctors are queried the same way whether or not they own the clinic.

### Acceptance criteria (maps to section 4)
- A secretary in clinic A is rejected on any clinic B endpoint.
- A secretary in both A and B passes checks in both, using the role assigned in each.
- Owner can perform any action in each owned clinic without holding a role.
- Changing a role's permissions takes effect on the next request (cache invalidated).
- Removing a membership revokes access immediately.

## 7. Non-functional requirements

- Laravel 13, PHP 8.3+, MySQL, Redis for cache.
- Modular monolith: modules communicate through contracts and events, never through each other's internals.
- Every authorization rule has a feature test.
- No cross-clinic data leak: covered by tests that attempt cross-clinic access on every endpoint.

## 8. Planned later modules (not in this PRD yet)

Patients, Appointments (with doctor schedules), Visits (exam, diagnosis, prescription), Labs and Radiology, Billing. Each gets its own PRD section when it starts.

## 9. Open questions

1. API only (Sanctum tokens) or also server-rendered web? Assumed API-first.
2. Do patients belong to one clinic, or to the owner so history is shared across his clinics? Decide before the Patients module.
3. Can one user own clinics and also be an employee in someone else's clinic? Supported by the model; confirm it is wanted.
4. Should the owner be able to transfer clinic ownership?
5. Will the ERP later need a level above clinic (organization or company)? If yes, name the scope entity generically before more modules depend on it.
