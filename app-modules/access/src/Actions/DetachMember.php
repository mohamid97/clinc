<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Access\Models\ClinicMember;

class DetachMember
{
    public function __construct(private RevokeMemberRoles $revokeMemberRoles) {}

    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $member = ClinicMember::query()->where('user_id', $userId)->firstOrFail();
            $this->revokeMemberRoles->handle($userId);
            $member->delete();
        });
    }
}
