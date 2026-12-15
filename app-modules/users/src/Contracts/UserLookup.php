<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

interface UserLookup
{
    public function findById(int $userId): ?UserSummary;

    /**
     * @param  list<int>  $userIds
     * @return array<int, UserSummary>
     */
    public function findByIds(array $userIds): array;
}
