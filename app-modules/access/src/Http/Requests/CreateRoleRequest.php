<?php

declare(strict_types=1);

namespace Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use LogicException;
use Modules\Access\Services\PermissionCatalog;
use Modules\Access\Support\ClinicContext;

class CreateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();

        if ($clinicId === null) {
            throw new LogicException('A clinic context is required to create a role.');
        }

        $guardName = (string) config('access.guard_name', 'web');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('clinic_id', $clinicId)
                    ->where('guard_name', $guardName),
            ],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::in(app(PermissionCatalog::class)->names()),
            ],
        ];
    }
}
