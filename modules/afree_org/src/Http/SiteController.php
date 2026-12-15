<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\Site;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class SiteController
{
    public function index(Request $request): JsonResponse
    {
        $query = Site::query();
        $search = InputSanitizer::cleanText($request->string('q')->toString());

        if ($search !== null && $search !== '') {
            $pattern = InputSanitizer::likePattern($search);
            $query->where(static function ($builder) use ($pattern): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $sites = $query->orderBy('code')->limit(100)->get();

        return new JsonResponse([
            'data' => $sites->map(static fn (Site $site): array => $site->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('org_sites', 'code')->where('organization_id', $orgContext->require()),
            ],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'is_headquarters' => ['sometimes', 'boolean'],
        ]);

        $input = InputSanitizer::cleanArray($input, ['name', 'address', 'city', 'country_code']);

        $site = DB::transaction(static function () use ($input, $audit): Site {
            $site = Site::query()->create($input);
            $audit->record('org.site.created', 'org_site', $site->id, ['code' => $site->code]);

            return $site;
        });

        return new JsonResponse(['data' => $site->toApiArray()], 201);
    }

    public function update(Request $request, string $siteId, AuditTrail $audit): JsonResponse
    {
        $site = Site::query()->findOrFail($siteId);

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'is_headquarters' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $input = InputSanitizer::cleanArray($input, ['name', 'address', 'city', 'country_code']);

        DB::transaction(static function () use ($site, $input, $audit): void {
            $site->update($input);
            $audit->record('org.site.updated', 'org_site', $site->id, ['code' => $site->code]);
        });

        return new JsonResponse(['data' => $site->toApiArray()]);
    }
}
