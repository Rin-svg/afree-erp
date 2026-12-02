<?php

declare(strict_types=1);

namespace Afree\Base\Events\Outbox;

final class RelayReport
{
    public int $published = 0;

    public int $retried = 0;

    public int $deadLettered = 0;

    public function total(): int
    {
        return $this->published + $this->retried + $this->deadLettered;
    }
}
