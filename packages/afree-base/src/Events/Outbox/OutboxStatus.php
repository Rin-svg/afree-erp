<?php

declare(strict_types=1);

namespace Afree\Base\Events\Outbox;

enum OutboxStatus: string
{
    /** Waiting for (re)delivery once available_at is reached. */
    case Pending = 'pending';

    /** Delivered to every listener. */
    case Published = 'published';

    /** Dead letter: retries exhausted, needs an operator to replay it. */
    case Failed = 'failed';
}
