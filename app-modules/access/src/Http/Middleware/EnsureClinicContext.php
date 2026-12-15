<?php

declare(strict_types=1);

namespace Modules\Access\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Access\Support\ClinicContext;
use Modules\Clinics\Contracts\ClinicLookup;
use Symfony\Component\HttpFoundation\Response;

class EnsureClinicContext
{
    public function __construct(
        private ClinicLookup $clinicLookup,
        private ClinicContext $clinicContext,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clinicId = $this->resolveClinicId($request);
        $user = $request->user();

        if (! $user instanceof Authenticatable) {
            abort(401);
        }

        $clinic = $this->clinicLookup->findById($clinicId);

        if ($clinic === null) {
            abort(404);
        }

        $userId = (int) $user->getAuthIdentifier();
        $isOwner = $clinic->ownerId === $userId;
        $isActiveMember = DB::table('clinic_user')
            ->where('clinic_id', $clinicId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->exists();

        if (! $isOwner && ! $isActiveMember) {
            abort(404);
        }

        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($clinicId);
            $this->clinicContext->activate($clinic);
            $this->clearPermissionRelations($user);

            return $next($request);
        } finally {
            setPermissionsTeamId($previousTeamId);
            $this->clinicContext->clear();
            $this->clearPermissionRelations($user);
        }
    }

    private function resolveClinicId(Request $request): int
    {
        $routeClinic = $request->route('clinic');
        $headerClinic = $request->header('X-Clinic-Id');

        if ($routeClinic instanceof Model) {
            $routeClinic = $routeClinic->getKey();
        }

        if ($headerClinic !== null && trim($headerClinic) === '') {
            $headerClinic = null;
        }

        $routeClinicId = $this->validatedClinicId($routeClinic);
        $headerClinicId = $this->validatedClinicId($headerClinic);

        if ($routeClinic !== null && $headerClinic !== null && $routeClinicId !== $headerClinicId) {
            abort(400, 'The clinic route and X-Clinic-Id header do not match.');
        }

        $clinicId = $routeClinicId ?? $headerClinicId;

        if ($clinicId === null) {
            abort(400, 'An active clinic is required.');
        }

        return $clinicId;
    }

    private function validatedClinicId(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $clinicId = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($clinicId === false) {
            abort(400, 'The clinic identifier must be a positive integer.');
        }

        return $clinicId;
    }

    private function clearPermissionRelations(Authenticatable $user): void
    {
        if (! $user instanceof Model) {
            return;
        }

        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');
    }
}
