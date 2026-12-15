<?php

declare(strict_types=1);

namespace Modules\Clinics\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Clinics\Actions\CreateClinic;
use Modules\Clinics\Actions\ListClinics;
use Modules\Clinics\Actions\ShowClinic;
use Modules\Clinics\Actions\UpdateClinic;
use Modules\Clinics\Http\Requests\StoreClinicRequest;
use Modules\Clinics\Http\Requests\UpdateClinicRequest;
use Modules\Clinics\Http\Resources\ClinicResource;

class ClinicController
{
    public function index(Request $request, ListClinics $listClinics): AnonymousResourceCollection
    {
        return ClinicResource::collection($listClinics->handle($this->ownerId($request)));
    }

    public function store(StoreClinicRequest $request, CreateClinic $createClinic): JsonResponse
    {
        $validated = $request->validated();
        $clinic = $createClinic->handle(
            $this->ownerId($request),
            $validated['name'],
            $validated['settings'] ?? null,
        );

        return (new ClinicResource($clinic))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $clinic, ShowClinic $showClinic): ClinicResource
    {
        return new ClinicResource($showClinic->handle($clinic, $this->ownerId($request)));
    }

    public function update(
        UpdateClinicRequest $request,
        int $clinic,
        UpdateClinic $updateClinic,
    ): ClinicResource {
        return new ClinicResource(
            $updateClinic->handle($clinic, $this->ownerId($request), $request->validated()),
        );
    }

    private function ownerId(Request $request): int
    {
        $user = $request->user();

        if (! $user instanceof Authenticatable) {
            abort(401);
        }

        return (int) $user->getAuthIdentifier();
    }
}
