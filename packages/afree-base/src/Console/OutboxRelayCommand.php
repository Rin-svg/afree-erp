<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Events\Outbox\OutboxRelay;
use Illuminate\Console\Command;

final class OutboxRelayCommand extends Command
{
    protected $signature = 'afree:outbox:relay {--limit= : Maximum number of messages to deliver}';

    protected $description = 'Deliver due outbox messages to their listeners (scheduled every minute).';

    public function handle(OutboxRelay $relay): int
    {
        $limit = $this->option('limit');
        $report = $relay->relay(is_numeric($limit) ? max(1, (int) $limit) : null);

        $this->info(sprintf(
            '%d published, %d to retry, %d dead-lettered.',
            $report->published,
            $report->retried,
            $report->deadLettered,
        ));

        return self::SUCCESS;
    }
}
