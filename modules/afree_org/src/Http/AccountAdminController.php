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

final class AccountAdminController
{
    public function index(Request $request): JsonResponse
    {
        $query = AccountAssignment::query();
        $search = InputSanitizer::cleanText($request->string('q')->toString());

        if ($search !== null && $search !== '') {
            $pattern = InputSanitizer::likePattern($search);
            $query->whereRaw("LOWER(COALESCE(job_title, '')) LIKE ? ESCAPE '!'", [$pattern]);
        }

        $accounts = $query->orderBy('created_at')->limit(100)->get();

        return new JsonResponse([
            'data' => $accounts->map(static fn (AccountAssignment $item): array => $item->toApiArray())->all(),
        ]);
    }

    public function upsert(Request $request, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'user_id' => ['required', 'uuid'],
            'site_id' => ['nullable', 'uuid'],
            'department_id' => ['nullable', 'uuid'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'string', 'in:active,suspended'],
        ]);

        $input = InputSanitizer::cleanArray($input, ['job_title']);
        $orgId = $orgContext->require();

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
