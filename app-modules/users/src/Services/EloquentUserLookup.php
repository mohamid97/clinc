<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Contracts\UserLookup;
use Modules\Users\Contracts\UserSummary;
use Modules\Users\Models\User;

class EloquentUserLookup implements UserLookup
{
    public function findById(int $userId): ?UserSummary
    {
        $user = User::query()->find($userId);

        if ($user === null) {
            return null;
        }

        return $this->summarize($user);
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, UserSummary>
     */
    public function findByIds(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return User::query()
            ->whereKey($userIds)
            ->get()
            ->mapWithKeys(fn (User $user): array => [$user->getKey() => $this->summarize($user)])
            ->all();
    }

    private function summarize(User $user): UserSummary
    {
        return new UserSummary(
            id: (int) $user->getKey(),
            name: (string) $user->name,
            email: (string) $user->email,
            phone: $user->phone,
            isActive: (bool) $user->is_active,
        );
    }
}
