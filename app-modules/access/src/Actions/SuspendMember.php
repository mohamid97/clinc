<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Access\Models\ClinicMember;

class SuspendMember
{
    public function __construct(private RevokeMemberRoles $revokeMemberRoles) {}

    public function handle(int $userId): ClinicMember
    {
        return DB::transaction(function () use ($userId): ClinicMember {
            $member = ClinicMember::query()->where('user_id', $userId)->firstOrFail();
            $this->revokeMemberRoles->handle($userId);
            $member->status = 'suspended';
            $member->save();

            return $member->refresh();
        });
    }
}
