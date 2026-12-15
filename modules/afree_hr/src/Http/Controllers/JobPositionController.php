<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Http\Requests\StoreJobPositionRequest;
use Afree\Hr\Http\Resources\JobPositionResource;
use Afree\Hr\Infrastructure\Models\JobPosition;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class JobPositionController
{
    public function __construct(private readonly HrAuthorizer $auth)
    {
    }

    public function index(): AnonymousResourceCollection
    {
        $this->auth->authorize('hr.employee.read');

        return JobPositionResource::collection(JobPosition::query()->orderBy('title')->get());
    }

    public function store(StoreJobPositionRequest $request): JsonResponse
    {
        $this->auth->authorize('hr.position.manage');

        return (new JobPositionResource(JobPosition::create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(StoreJobPositionRequest $request, string $position): JobPositionResource
    {
        $this->auth->authorize('hr.position.manage');
        $model = JobPosition::query()->findOrFail($position);
        $model->update($request->validated());

        return new JobPositionResource($model);
    }
}
