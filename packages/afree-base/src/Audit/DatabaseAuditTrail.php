<?php

declare(strict_types=1);

namespace Afree\Base\Audit;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\HasOrganization;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class DatabaseAuditTrail implements AuditTrail
{
    public const string REDACTED = '[REDACTED]';

    /**
     * @param  list<string>  $sensitiveKeys  lower-case key fragments to redact
     */
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuthFactory $auth,
        private readonly OrganizationContext $organizations,
        private readonly CorrelationContext $correlation,
        private readonly ?Request $request,
        private readonly array $sensitiveKeys,
    ) {}

    public function record(
        string $action,
        ?string $subjectType = null,
        ?string $subjectId = null,
        array $changes = [],
        array $metadata = [],
    ): void {
        if (preg_match(self::ACTION_PATTERN, $action) !== 1) {
            throw new InvalidArgumentException("Invalid audit action [{$action}].");
        }

        $actor = $this->auth->guard()->user();
        $organizationId = $this->organizations->id()
            ?? ($actor instanceof HasOrganization ? $actor->organizationId() : null);

        if ($this->request !== null) {
            $metadata = [
                ...$metadata,
                'ip' => $this->request->ip(),
                'user_agent' => Str::limit((string) $this->request->userAgent(), 255, ''),
            ];
        }

        $this->database->table('base_audit_log')->insert([
            'id' => (string) Str::uuid7(),
            'organization_id' => $organizationId,
            'actor_id' => $actor === null ? null : (string) $actor->getAuthIdentifier(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'changes' => $changes === [] ? null : json_encode($this->redact($changes), JSON_THROW_ON_ERROR),
            'metadata' => $metadata === [] ? null : json_encode($this->redact($metadata), JSON_THROW_ON_ERROR),
            'correlation_id' => $this->correlation->current(),
            'occurred_at' => Carbon::now(),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $values[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

        return $values;
    }

    private function isSensitive(string $key): bool
    {
        $normalized = strtolower($key);

        foreach ($this->sensitiveKeys as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
