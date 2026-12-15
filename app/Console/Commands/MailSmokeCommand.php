<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\OperationsSmokeMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class MailSmokeCommand extends Command
{
    protected $signature = 'afree:ops:mail-smoke {recipient : Destination for the delivery check}';

    protected $description = 'Send a production email delivery check';

    public function handle(): int
    {
        $recipient = (string) $this->argument('recipient');
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('The recipient must be a valid email address.');

            return self::FAILURE;
        }

        $reference = (string) Str::uuid();
        Mail::to($recipient)->send(new OperationsSmokeMail($reference));

        $this->info('Mail transport accepted the smoke-test message. Reference: '.$reference);

        return self::SUCCESS;
    }
}
