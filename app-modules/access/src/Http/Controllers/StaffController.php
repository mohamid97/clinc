<?php

declare(strict_types=1);

namespace Modules\Access\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use LogicException;
use Modules\Access\Actions\AssignRole;
use Modules\Access\Actions\AttachMember;
use Modules\Access\Actions\DetachMember;
use Modules\Access\Actions\ListMembers;
use Modules\Access\Actions\RemoveRole;
use Modules\Access\Actions\SuspendMember;
use Modules\Access\Http\Requests\AttachMemberRequest;
use Modules\Access\Http\Resources\StaffResource;
use Modules\Users\Contracts\UserLookup;

class StaffController
{
    public function index(int $clinic, ListMembers $listMembers): AnonymousResourceCollection
    {
        return StaffResource::collection($listMembers->handle());
    }

    public function indexFromHeader(
        ListMembers $listMembers,
    ): AnonymousResourceCollection {
        return StaffResource::collection($listMembers->handle());
    }

    public function store(
        AttachMemberRequest $request,
        int $clinic,
        AttachMember $attachMember,
        UserLookup $userLookup,
        ListMembers $listMembers,
    ): JsonResponse {
        $member = $attachMember->handle((int) $request->validated('user_id'));
        $user = $userLookup->findById($member->user_id);

        if ($user === null) {
            throw new LogicException('An attached member must have a user summary.');
        }

        $resource = new StaffResource([
            'membership' => $member,
            'user' => $user,
            'roles' => $listMembers->rolesFor($member->user_id),
        ]);

        return $resource->response()->setStatusCode(201);
    }

    public function suspend(
        int $clinic,
        int $member,
        SuspendMember $suspendMember,
        UserLookup $userLookup,
        ListMembers $listMembers,
    ): StaffResource {
        $membership = $suspendMember->handle($member);
        $user = $userLookup->findById($member);

        if ($user === null) {
            abort(404);
        }

        return new StaffResource([
            'membership' => $membership,
            'user' => $user,
            'roles' => $listMembers->rolesFor($member),
        ]);
    }

    public function destroy(int $clinic, int $member, DetachMember $detachMember): Response
    {
        $detachMember->handle($member);

        return response()->noContent();
    }

    public function assignRole(
        int $clinic,
        int $member,
        int $role,
        AssignRole $assignRole,
        UserLookup $userLookup,
        ListMembers $listMembers,
    ): StaffResource {
        $membership = $assignRole->handle($member, $role);
        $user = $userLookup->findById($member);

        if ($user === null) {
            abort(404);
        }

        return new StaffResource([
            'membership' => $membership,
            'user' => $user,
            'roles' => $listMembers->rolesFor($member),
        ]);
    }

    public function removeRole(
        int $clinic,
        int $member,
        int $role,
        RemoveRole $removeRole,
        UserLookup $userLookup,
        ListMembers $listMembers,
    ): StaffResource {
        $membership = $removeRole->handle($member, $role);
        $user = $userLookup->findById($member);

        if ($user === null) {
            abort(404);
        }

        return new StaffResource([
            'membership' => $membership,
            'user' => $user,
            'roles' => $listMembers->rolesFor($member),
        ]);
    }
}
