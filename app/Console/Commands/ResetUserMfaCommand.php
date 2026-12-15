<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ResetUserMfaCommand extends Command
{
    protected $signature = 'afree:users:mfa-reset {email} {--incident=}';

    protected $description = 'Réinitialiser le MFA d’un compte via une procédure opérateur de secours';

    public function handle(OrganizationContext $organizations, AuditTrail $audit): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $incident = trim((string) $this->option('incident'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || preg_match('/^[A-Za-z0-9._:-]{6,80}$/', $incident) !== 1) {
            $this->error('Une adresse e-mail et une référence d’incident valide sont obligatoires.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->where('is_active', true)->first();
        if (! $user instanceof User || $user->mfa_enabled_at === null) {
            $this->error('Aucun compte actif avec MFA ne correspond à cette demande.');

            return self::FAILURE;
        }

        $operator = trim((string) $this->ask('Identifiant opérateur'));
        $approver = trim((string) $this->ask('Identifiant du second approbateur'));
        if ($operator === '' || $approver === '' || mb_strtolower($operator) === mb_strtolower($approver)) {
            $this->error('Deux identifiants opérateur distincts sont requis.');

            return self::FAILURE;
        }

        if (! $this->confirm("Réinitialiser le MFA de [{$email}] pour l’incident [{$incident}] ?")) {
            $this->warn('Aucune modification effectuée.');

            return self::FAILURE;
        }

        $reset = DB::transaction(function () use ($user, $incident, $operator, $approver, $organizations, $audit): bool {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            if (! $lockedUser->is_active || $lockedUser->mfa_enabled_at === null) {
                return false;
            }

            $lockedUser->forceFill([
                'mfa_secret' => null,
                'mfa_enabled_at' => null,
                'mfa_last_counter' => null,
                'auth_version' => (int) $lockedUser->auth_version + 1,
                'remember_token' => Str::random(60),
            ])->save();
            $lockedUser->tokens()->delete();
            DB::table('base_user_recovery_codes')->where('user_id', $lockedUser->getKey())->delete();
            $organizations->runAs($lockedUser->organizationId(), function () use ($audit, $lockedUser, $incident, $operator, $approver): void {
                $audit->record(
                    'base.user.mfa_reset',
                    'base_user',
                    (string) $lockedUser->getKey(),
                    ['after' => ['mfa_enabled' => false]],
                    [
                        'incident' => $incident,
                        'operator' => $operator,
                        'approver' => $approver,
                        'break_glass' => true,
                    ],
                );
            });

            return true;
        });
        if (! $reset) {
            $this->error('Le compte a changé pendant la demande ; aucune réinitialisation effectuée.');

            return self::FAILURE;
        }

        $this->info('MFA réinitialisé ; l’utilisateur devra le configurer à nouveau.');

        return self::SUCCESS;
    }
}
