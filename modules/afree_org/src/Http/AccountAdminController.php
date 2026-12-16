<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\AccountAssignment;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class AccountAdminController
{
    public function index(Request $request): JsonResponse
    {
        $query = AccountAssignment::query();
        InputSanitizer::applyLikeSearch($query, $request->string('q')->toString(), ['job_title']);

        $accounts = $query->orderBy('created_at')->limit(100)->get();

        return new JsonResponse([
            'data' => $accounts->map(static fn (AccountAssignment $item): array => $item->toApiArray())->all(),
        ]);
    }

    public function upsert(Request $request, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        $orgId = $orgContext->require();

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'user_id' => ['required', 'uuid'],
            'site_id' => [
                'nullable',
                'uuid',
                Rule::exists('org_sites', 'id')->where('organization_id', $orgId),
            ],
            'department_id' => [
                'nullable',
                'uuid',
                Rule::exists('org_departments', 'id')->where('organization_id', $orgId),
            ],
            'job_title' => ['nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'string', 'in:active,suspended'],
        ]);

        $input = InputSanitizer::cleanArray($input, ['job_title']);

        $assignment = DB::transaction(static function () use ($orgId, $input, $audit): AccountAssignment {
            $assignment = AccountAssignment::query()->updateOrCreate(
                ['organization_id' => $orgId, 'user_id' => $input['user_id']],
                $input,
            );
            $audit->record('org.account.assigned', 'org_account_assignment', $assignment->id, [
                'user_id' => $assignment->user_id,
                'status' => $assignment->status,
            ]);

            return $assignment;
        });

        return new JsonResponse(['data' => $assignment->toApiArray()]);
    }
}
