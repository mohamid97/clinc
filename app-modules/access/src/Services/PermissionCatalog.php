<?php

declare(strict_types=1);

namespace Modules\Access\Services;

use BackedEnum;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;

final class PermissionCatalog
{
    /**
     * @return list<string>
     */
    public function names(): array
    {
        $names = [];

        foreach (config('access.permission_enums', []) as $enumClass) {
            if (! is_string($enumClass) || ! enum_exists($enumClass) || ! is_subclass_of($enumClass, BackedEnum::class)) {
                throw new InvalidArgumentException('Every permission catalog entry must be a backed enum class.');
            }

            foreach ($enumClass::cases() as $permission) {
                if (! is_string($permission->value)) {
                    throw new InvalidArgumentException('Permission enum values must be strings.');
                }

                $names[] = $permission->value;
            }
        }

        return array_values(array_unique($names));
    }

    public function sync(): int
    {
        $guardName = (string) config('access.guard_name', 'web');
        $created = 0;

        foreach ($this->names() as $name) {
            if (Permission::findOrCreate($name, $guardName)->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }
}
