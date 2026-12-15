<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Access\Models\ClinicMember;
use Modules\Access\Support\ClinicContext;
use Modules\Users\Contracts\UserLookup;
use Modules\Users\Contracts\UserSummary;

class ListMembers
{
    public function __construct(
        private ClinicContext $clinicContext,
        private UserLookup $userLookup,
    ) {}

    /**
     * @return Collection<int, array{membership: ClinicMember, user: UserSummary, roles: list<string>}>
     */
    public function handle(): Collection
    {
        $members = ClinicMember::query()->orderBy('user_id')->get();
        $userIds = $members->pluck('user_id')->all();
        $users = $this->userLookup->findByIds($userIds);
        $rolesByUserId = $this->roleNamesByUserId($userIds);

        return $members
            ->filter(fn (ClinicMember $member): bool => isset($users[$member->user_id]))
            ->map(fn (ClinicMember $member): array => [
                'membership' => $member,
                'user' => $users[$member->user_id],
                'roles' => $rolesByUserId[$member->user_id] ?? [],
            ])
            ->values();
    }

    /**
     * @return list<string>
     */
    public function rolesFor(int $userId): array
    {
        return $this->roleNamesByUserId([$userId])[$userId] ?? [];
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, list<string>>
     */
    private function roleNamesByUserId(array $userIds): array
    {
        $clinicId = $this->clinicContext->clinicId();

        if ($clinicId === null) {
            abort(400, 'An active clinic is required.');
        }

        if ($userIds === []) {
            return [];
        }

        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $rolePivot = $columnNames['role_pivot_key'] ?? 'role_id';
        $modelKey = $columnNames['model_morph_key'] ?? 'model_id';
        $teamKey = $columnNames['team_foreign_key'] ?? 'clinic_id';
        $guardName = (string) config('access.guard_name', 'web');
        $userModel = getModelForGuard($guardName);

        if (! is_string($userModel)) {
            throw new LogicException('The configured authentication guard has no user model.');
        }

        /** @var Collection<int, object> $rows */
        $rows = DB::table($tableNames['model_has_roles'].' as member_roles')
            ->join(
                $tableNames['roles'].' as clinic_roles',
                'clinic_roles.id',
                '=',
                'member_roles.'.$rolePivot,
            )
            ->where('member_roles.'.$teamKey, $clinicId)
            ->where('clinic_roles.'.$teamKey, $clinicId)
            ->where('member_roles.model_type', $userModel)
            ->whereIn('member_roles.'.$modelKey, $userIds)
            ->orderBy('clinic_roles.name')
            ->get([
                'member_roles.'.$modelKey.' as user_id',
                'clinic_roles.name as role_name',
            ]);

        return $rows
            ->groupBy('user_id')
            ->map(fn (Collection $userRoles): array => $userRoles->pluck('role_name')->all())
            ->all();
    }
}
