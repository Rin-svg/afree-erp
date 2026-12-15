<?php

declare(strict_types=1);

namespace Afree\Reporting\Http;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Reporting\Application\Notifications\CreateNotificationRule;
use Afree\Reporting\Application\Notifications\DeleteNotificationRule;
use Afree\Reporting\Application\Notifications\UpdateNotificationRule;
use Afree\Reporting\Domain\NotificationRuleType;
use Afree\Reporting\Infrastructure\NotificationRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class NotificationRuleController
{
    public function index(): JsonResponse
    {
        return new JsonResponse([
            'data' => NotificationRule::query()->orderBy('name')->get()
                ->map(static fn (NotificationRule $rule): array => $rule->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, CreateNotificationRule $createRule, OrganizationContext $organization): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true, organizationId: $organization->require()));

        return new JsonResponse(['data' => $createRule($input)->toApiArray()], 201);
    }

    public function show(string $rule): JsonResponse
    {
        /** @var NotificationRule $found */
        $found = NotificationRule::query()->findOrFail($rule);

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function update(string $rule, Request $request, UpdateNotificationRule $updateRule, OrganizationContext $organization): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false, organizationId: $organization->require()));

        return new JsonResponse(['data' => $updateRule($rule, $input)->toApiArray()]);
    }

    public function destroy(string $rule, DeleteNotificationRule $deleteRule): JsonResponse
    {
        $deleteRule($rule);

        return new JsonResponse(null, 204);
    }

    /** @return array<string, list<mixed>> */
    private function rules(bool $required, string $organizationId): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:120'],
            'type' => [$presence, 'string', Rule::in(NotificationRuleType::values())],
            'threshold' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            // Le destinataire doit être un utilisateur de la même organisation.
            'recipient_user_id' => [$presence, 'uuid', Rule::exists('base_users', 'id')->where('organization_id', $organizationId)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
