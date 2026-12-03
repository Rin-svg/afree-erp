<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Identity\User;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Issues a Sanctum API token for a user. The token can only use the
 * permissions listed with --ability, and only those the user's roles grant.
 */
final class TokensIssueCommand extends Command
{
    protected $signature = 'afree:tokens:issue
        {email : Email of the user}
        {name : Label of the token, e.g. "Intégration comptable"}
        {--ability=* : Permission code the token may use (repeat the option); "*" for every permission of the user}
        {--expires= : Lifetime in days}';

    protected $description = 'Issue an API token limited to some permissions.';

    public function handle(ConnectionInterface $database): int
    {
        $user = User::query()->where('email', mb_strtolower(trim((string) $this->argument('email'))))->first();

        if ($user === null) {
            $this->error('Unknown user.');

            return self::FAILURE;
        }

        /** @var list<string> $abilities */
        $abilities = array_values(array_unique(array_map('strval', (array) $this->option('ability'))));

        if ($abilities === []) {
            $this->error('Give at least one --ability (a permission code, or "*").');

            return self::INVALID;
        }

        $codes = array_values(array_filter($abilities, static fn (string $ability): bool => $ability !== '*'));

        foreach ($codes as $code) {
            if (preg_match(Authorizer::PERMISSION_PATTERN, $code) !== 1) {
                $this->error("[{$code}] is not a permission code.");

                return self::INVALID;
            }
        }

        $unknown = array_diff($codes, $database->table('base_permissions')->whereIn('code', $codes)->pluck('code')->all());

        if ($unknown !== []) {
            $this->error('Unknown permission(s): '.implode(', ', $unknown).'.');

            return self::INVALID;
        }

        $days = $this->option('expires');
        $expiresAt = is_numeric($days) ? Carbon::now()->addDays(max(1, (int) $days)) : null;

        $token = $user->createToken((string) $this->argument('name'), $abilities, $expiresAt);

        $this->line('Copy this token now, it will not be shown again:');
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }
}
