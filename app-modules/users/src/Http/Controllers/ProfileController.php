<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Users\Actions\ChangePassword;
use Modules\Users\Actions\DeactivateUser;
use Modules\Users\Actions\UpdateProfile;
use Modules\Users\Http\Requests\ChangePasswordRequest;
use Modules\Users\Http\Requests\UpdateProfileRequest;
use Modules\Users\Http\Resources\UserResource;
use Modules\Users\Models\User;

class ProfileController
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function update(UpdateProfileRequest $request, UpdateProfile $updateProfile): UserResource
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        return new UserResource($updateProfile->handle($user, $request->validated()));
    }

    public function changePassword(ChangePasswordRequest $request, ChangePassword $changePassword): UserResource
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $validated = $request->validated();
        $changePassword->handle($user, $validated['current_password'], $validated['password']);

        return new UserResource($user);
    }

    public function deactivate(Request $request, DeactivateUser $deactivateUser): UserResource
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $deactivateUser->handle($user);

        return new UserResource($user);
    }
}
