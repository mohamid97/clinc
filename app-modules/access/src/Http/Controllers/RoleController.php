<?php

declare(strict_types=1);

namespace Modules\Access\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Access\Actions\CreateRole;
use Modules\Access\Actions\ListRoles;
use Modules\Access\Actions\UpdateRolePermissions;
use Modules\Access\Http\Requests\CreateRoleRequest;
use Modules\Access\Http\Requests\UpdateRolePermissionsRequest;
use Modules\Access\Http\Resources\RoleResource;

class RoleController
{
    public function index(int $clinic, ListRoles $listRoles): AnonymousResourceCollection
    {
        return RoleResource::collection($listRoles->handle());
    }

    public function indexFromHeader(ListRoles $listRoles): AnonymousResourceCollection
    {
        return RoleResource::collection($listRoles->handle());
    }

    public function store(
        CreateRoleRequest $request,
        int $clinic,
        CreateRole $createRole,
    ): JsonResponse {
        $role = $createRole->handle(
            $request->validated('name'),
            $request->validated('permissions', []),
        );

        return (new RoleResource($role))->response()->setStatusCode(201);
    }

    public function update(
        UpdateRolePermissionsRequest $request,
        int $clinic,
        int $role,
        UpdateRolePermissions $updateRolePermissions,
    ): RoleResource {
        return new RoleResource(
            $updateRolePermissions->handle($role, $request->validated('permissions')),
        );
    }
}
