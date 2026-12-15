<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\CompanyProfile;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CompanyProfileController
{
    public function show(OrganizationContext $orgContext): JsonResponse
    {
        $profile = CompanyProfile::query()
            ->where('organization_id', $orgContext->require())
            ->first();

        return new JsonResponse([
            'data' => $profile?->toApiArray(),
        ]);
    }

    public function upsert(Request $request, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'legal_name' => ['required', 'string', 'max:160'],
            'trade_name' => ['nullable', 'string', 'max:160'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
        ]);

        $input = InputSanitizer::cleanArray($input, [
            'legal_name',
            'trade_name',
            'tax_id',
            'registration_number',
            'phone',
            'address',
            'city',
            'country_code',
        ]);

        $orgId = $orgContext->require();

        $profile = DB::transaction(static function () use ($orgId, $input, $audit): CompanyProfile {
            $profile = CompanyProfile::query()->updateOrCreate(
                ['organization_id' => $orgId],
                $input,
            );
            $audit->record('org.profile.updated', 'org_company_profile', $profile->id, [
                'legal_name' => $profile->legal_name,
            ]);

            return $profile;
        });

        return new JsonResponse(['data' => $profile->toApiArray()]);
    }
}
