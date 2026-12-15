# ERD: users, clinics, access

Scope: modules `users`, `clinics`, `access`. Tables prefixed with Spatie's names (`roles`, `permissions`, `role_has_permissions`, `model_has_roles`) come from `spatie/laravel-permission` with Teams enabled (`team_foreign_key = clinic_id`).

```mermaid
erDiagram
  USERS ||--o{ CLINICS : owns
  USERS ||--o{ CLINIC_USER : joins
  CLINICS ||--o{ CLINIC_USER : has
  CLINICS ||--o{ ROLES : defines
  ROLES ||--o{ MODEL_HAS_ROLES : assigned
  USERS ||--o{ MODEL_HAS_ROLES : receives
  ROLES ||--o{ ROLE_HAS_PERMISSIONS : grants
  PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : included
  USERS {
    bigint id PK
    string name
    string email UK
    string phone
    string password
    boolean is_active
    boolean is_system_owner
    timestamp last_login_at
    timestamp deleted_at
  }
  CLINICS {
    bigint id PK
    bigint owner_id FK
    string name
    json settings
  }
  CLINIC_USER {
    bigint id PK
    bigint clinic_id FK
    bigint user_id FK
    string status
    timestamp joined_at
  }
  ROLES {
    bigint id PK
    bigint clinic_id FK
    string name
    string guard_name
  }
  PERMISSIONS {
    bigint id PK
    string name UK
    string guard_name
  }
  ROLE_HAS_PERMISSIONS {
    bigint role_id FK
    bigint permission_id FK
  }
  MODEL_HAS_ROLES {
    bigint role_id FK
    bigint model_id FK
    string model_type
    bigint clinic_id FK
  }
```

## Notes

- `clinic_user` unique key: (`clinic_id`, `user_id`). It stores membership and status only, never the role.
- The role a user holds in a clinic lives in `model_has_roles` (`clinic_id` is the team key).
- `roles.clinic_id`: default roles are cloned into each clinic when it is created.
- The single system owner is created by the Users module seeder and marked by `users.is_system_owner`; no role or clinic membership is needed for system-wide access.
- The system owner creates clinics; `clinics.owner_id` records that account as the clinic owner.
- `model_has_roles.model_type` is always the `User` class in this app.
- Later modules attach to this: `doctor_schedules.clinic_user_id`, `appointments.clinic_id` and `appointments.doctor_id` (a `clinic_user.id`).
