<?php

declare(strict_types=1);

namespace Modules\Access\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Access\Models\ClinicMember;
use Modules\Users\Contracts\UserSummary;

/** @var array{membership: ClinicMember, user: UserSummary, roles: list<string>} $resource */
class StaffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var ClinicMember $membership */
        $membership = $this->resource['membership'];

        /** @var UserSummary $user */
        $user = $this->resource['user'];

        return [
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => $user->isActive,
            'status' => $membership->status,
            'joined_at' => $membership->joined_at,
            'roles' => $this->resource['roles'],
        ];
    }
}
