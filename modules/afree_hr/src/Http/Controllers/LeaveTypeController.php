<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Controllers;

use Afree\Hr\Http\Requests\StoreLeaveTypeRequest;
use Afree\Hr\Http\Resources\LeaveTypeResource;
use Afree\Hr\Infrastructure\Models\LeaveType;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class LeaveTypeController
{
    public function __construct(private readonly HrAuthorizer $auth)
    {
    }

    /** Liste visible de tout utilisateur connecté (pour choisir un type dans une demande). */
    public function index(): AnonymousResourceCollection
    {
        return LeaveTypeResource::collection(LeaveType::query()->orderBy('name')->get());
    }

    public function store(StoreLeaveTypeRequest $request): JsonResponse
    {
        $this->auth->authorize('hr.leavetype.manage');

        return (new LeaveTypeResource(LeaveType::create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(StoreLeaveTypeRequest $request, string $leaveType): LeaveTypeResource
    {
        $this->auth->authorize('hr.leavetype.manage');
        $model = LeaveType::query()->findOrFail($leaveType);
        $model->update($request->validated());

        return new LeaveTypeResource($model);
    }

    public function destroy(string $leaveType): Response
    {
        $this->auth->authorize('hr.leavetype.manage');
        LeaveType::query()->findOrFail($leaveType)->delete();

        return response()->noContent();
    }
}
