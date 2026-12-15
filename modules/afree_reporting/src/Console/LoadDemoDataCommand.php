<?php

declare(strict_types=1);

namespace Afree\Reporting\Console;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Reporting\Application\Demo\DemoDataset;
use Afree\Reporting\Infrastructure\FactSale;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;

/** Charge des DONNÉES FICTIVES pour montrer le reporting avant l'arrivée des autres modules. */
final class LoadDemoDataCommand extends Command
{
    protected $signature = 'afree:reporting:demo {organization : identifiant (uuid) de l\'organisation}';

    protected $description = 'Charge des données fictives de démonstration dans le reporting (jamais en production).';

    public function handle(DemoDataset $dataset, OrganizationContext $organizations, ConnectionInterface $database): int
    {
        $organizationId = (string) $this->argument('organization');

        if (! $database->table('base_organizations')->where('id', $organizationId)->exists()) {
            $this->error("Organisation [{$organizationId}] introuvable.");

            return self::FAILURE;
        }

        /** @var int $count */
        $count = $organizations->runAs($organizationId, static function () use ($dataset, $organizationId, $database): int {
            $alreadyLoaded = FactSale::query()->where('message_id', 'like', DemoDataset::MESSAGE_PREFIX.'%')->exists();
            if ($alreadyLoaded) {
                return 0;
            }

            return $database->transaction(static fn (): int => $dataset->load($organizationId, new DateTimeImmutable('today')));
        });

        if ($count === 0) {
            $this->info('Les données fictives sont déjà chargées pour cette organisation.');

            return self::SUCCESS;
        }

        $this->info("{$count} événements fictifs enregistrés dans le reporting.");
        $this->warn('Attention : ce sont des données de démonstration, pas des données réelles.');

        return self::SUCCESS;
    }
}
