<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Crm\Domain\CrmInvalid;
use Illuminate\Contracts\Auth\Factory as AuthFactory;

/**
 * Users of the current organization, read through the core's public
 * AccountAdministration contract: owners of leads and opportunities and
 * assignees of activities are chosen among the active users.
 */
final class CrmUsers
{
    /** @var array<string, array{id: string, name: string, email: string}>|null */
    private ?array $active = null;

    public function __construct(
        private readonly AccountAdministration $accounts,
        private readonly AuthFactory $auth,
    ) {}

    /** The authenticated user, or null outside a request (console, listeners). */
    public function currentUserId(): ?string
    {
        $user = $this->auth->guard()->user();

        return $user === null ? null : (string) $user->getAuthIdentifier();
    }

    /** @return array<string, array{id: string, name: string, email: string}> active users, keyed by id, sorted by name */
    public function active(): array
    {
        if ($this->active !== null) {
            return $this->active;
        }

        $users = [];

        foreach ($this->accounts->listUsers() as $user) {
            if ($user['is_active']) {
                $users[$user['id']] = ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email']];
            }
        }

        uasort($users, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $this->active = $users;
    }

    /** @return array{id: string, name: string, email: string}|null */
    public function find(?string $userId): ?array
    {
        return $userId === null ? null : ($this->active()[$userId] ?? null);
    }

    /**
     * Resolves the user a record is given to: the requested one, which must be
     * an active user of the organization, or the current user by default.
     *
     * @throws CrmInvalid
     */
    public function resolve(mixed $requested): ?string
    {
        if (! is_string($requested) || $requested === '') {
            return $this->currentUserId();
        }

        if ($this->find($requested) === null) {
            throw CrmInvalid::unknownUser($requested);
        }

        return $requested;
    }

    /** Forgets the cached list, for long-running processes that change organization. */
    public function reset(): void
    {
        $this->active = null;
    }
}
