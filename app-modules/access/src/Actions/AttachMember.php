<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Access\Models\ClinicMember;
use Modules\Access\Support\ClinicContext;
use Modules\Users\Contracts\UserLookup;

class AttachMember
{
    public function __construct(
        private UserLookup $userLookup,
        private ClinicContext $clinicContext,
    ) {}

    public function handle(int $userId): ClinicMember
    {
        if ($this->clinicContext->clinicId() === null) {
            throw new LogicException('A clinic context is required to attach a member.');
        }

        $user = $this->userLookup->findById($userId);

        if ($user === null || ! $user->isActive) {
            abort(404);
        }

        return DB::transaction(function () use ($userId): ClinicMember {
            $member = ClinicMember::query()->where('user_id', $userId)->first();

            if ($member === null) {
                $member = new ClinicMember([
                    'user_id' => $userId,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            } elseif ($member->status !== 'active') {
                $member->status = 'active';
                $member->joined_at = now();
            }

            $member->save();

            return $member->refresh();
        });
    }
}
