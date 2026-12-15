<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\OperationsSmokeMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class MailSmokeCommandTest extends TestCase
{
    public function test_mail_smoke_command_sends_a_message_to_the_requested_recipient(): void
    {
        Mail::fake();

        $this->artisan('afree:ops:mail-smoke', ['recipient' => 'ops@example.test'])
            ->assertSuccessful();

        Mail::assertSent(OperationsSmokeMail::class, static fn (OperationsSmokeMail $mail): bool => $mail->hasTo('ops@example.test'));
    }

    public function test_mail_smoke_command_rejects_an_invalid_recipient(): void
    {
        Mail::fake();

        $this->artisan('afree:ops:mail-smoke', ['recipient' => 'not-an-email'])
            ->expectsOutput('The recipient must be a valid email address.')
            ->assertFailed();

        Mail::assertNothingSent();
    }
}
