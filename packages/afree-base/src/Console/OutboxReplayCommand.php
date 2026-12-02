<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Afree\Base\Events\Outbox\OutboxStatus;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Puts dead-lettered messages back in the delivery queue once the cause of
 * the failure has been fixed. Attempts restart from zero.
 */
final class OutboxReplayCommand extends Command
{
    protected $signature = 'afree:outbox:replay
        {id? : Id of one failed message}
        {--all : Replay every failed message}';

    protected $description = 'Replay dead-lettered outbox messages.';

    public function handle(ConnectionInterface $database): int
    {
        $id = $this->argument('id');

        if (! is_string($id) && ! $this->option('all')) {
            $this->error('Give a message id or --all.');

            return self::INVALID;
        }

        $query = $database->table('base_outbox')->where('status', OutboxStatus::Failed->value);

        if (is_string($id)) {
            $query->where('id', $id);
        }

        $count = $query->update([
            'status' => OutboxStatus::Pending->value,
            'attempts' => 0,
            'available_at' => Carbon::now(),
        ]);

        $this->info("{$count} message(s) queued for delivery again.");

        return $count === 0 && is_string($id) ? self::FAILURE : self::SUCCESS;
    }
}
