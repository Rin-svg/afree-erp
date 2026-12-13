<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Afree\Base\Identity\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class CreateUserCommand extends Command
{
    protected $signature = 'afree:users:create';

    protected $description = 'Créer un compte utilisateur pour une organisation';

    public function handle(): int
    {
        $attributes = [
            'name' => trim((string) $this->ask('Nom complet')),
            'email' => Str::lower(trim((string) $this->ask('Adresse e-mail'))),
            'organization' => trim((string) $this->ask('Nom de l’organisation')),
        ];

        $validator = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('base_users', 'email')],
            'organization' => ['required', 'string', 'max:160'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = (string) $this->secret('Mot de passe (12 caractères minimum)');
        $confirmation = (string) $this->secret('Confirmer le mot de passe');

        if (strlen($password) < 12 || ! hash_equals($password, $confirmation)) {
            $this->error('Le mot de passe doit contenir au moins 12 caractères et correspondre à sa confirmation.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($attributes, $password): void {
            $organizationId = DB::table('base_organizations')
                ->where('name', $attributes['organization'])
                ->value('id');

            if (! is_string($organizationId)) {
                $organizationId = (string) Str::uuid();
                DB::table('base_organizations')->insert([
                    'id' => $organizationId,
                    'name' => $attributes['organization'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            User::query()->create([
                'organization_id' => $organizationId,
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'password' => $password,
            ]);
        });

        $this->info('Le compte Afree-ERP a été créé.');

        return self::SUCCESS;
    }
}
