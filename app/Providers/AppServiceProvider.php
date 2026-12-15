<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Event::listen(QueueBusy::class, static function (QueueBusy $event): void {
            Log::warning('queue.busy', [
                'connection' => $event->connection,
                'queue' => $event->queue,
                'size' => $event->size,
            ]);
        });

        RateLimiter::for('login', static function (Request $request): array {
            $email = $request->input('email');
            $normalizedEmail = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(5)->by(hash('sha256', $normalizedEmail.'|'.$request->ip())),
                Limit::perMinute(30)->by('login|'.$request->ip()),
            ];
        });

        RateLimiter::for('mfa-challenge', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by(hash('sha256', (string) $request->session()->get('mfa_login_user_id', 'unknown').'|'.$request->ip())));

        $this->assertProductionSecurityConfiguration();
    }

    private function assertProductionSecurityConfiguration(): void
    {
        if (! $this->app->environment('production')) {
            return;
        }

        $url = parse_url((string) config('app.url'));
        $configuredKey = config('app.key');
        $decodedKey = is_string($configuredKey) && str_starts_with($configuredKey, 'base64:')
            ? base64_decode(substr($configuredKey, 7), true)
            : $configuredKey;
        $problems = [];
        if ((bool) config('app.debug')) {
            $problems[] = 'APP_DEBUG must be false';
        }
        if (! is_string($decodedKey) || strlen($decodedKey) !== 32) {
            $problems[] = 'APP_KEY must be a valid 32-byte key';
        }
        if (! is_array($url) || ($url['scheme'] ?? null) !== 'https') {
            $problems[] = 'APP_URL must use HTTPS';
        }
        if (config('session.secure') !== true) {
            $problems[] = 'SESSION_SECURE_COOKIE must be true';
        }
        if (config('session.encrypt') !== true) {
            $problems[] = 'SESSION_ENCRYPT must be true';
        }
        if (config('session.http_only') !== true) {
            $problems[] = 'SESSION_HTTP_ONLY must be true';
        }
        if (! in_array(strtolower((string) config('session.same_site')), ['lax', 'strict'], true)) {
            $problems[] = 'SESSION_SAME_SITE must be Lax or Strict';
        }
        if (in_array(config('session.driver'), ['array', 'cookie', 'file'], true)) {
            $problems[] = 'SESSION_DRIVER must use a shared database or Redis store';
        }
        if (in_array(config('queue.default'), ['sync', 'null'], true)) {
            $problems[] = 'QUEUE_CONNECTION must use a durable queue backend';
        }
        if (config('queue.failed.driver') === 'null') {
            $problems[] = 'QUEUE_FAILED_DRIVER must persist failed jobs';
        }
        if ($this->mailerUsesUnsafeTransport(
            (string) config('mail.default'),
            (array) config('mail.mailers', []),
        )) {
            $problems[] = 'MAIL_MAILER must not use array or log transports, including as a fallback';
        }

        if ($problems !== []) {
            throw new LogicException('Unsafe production configuration: '.implode('; ', $problems).'.');
        }
    }

    /**
     * @param  array<string, mixed>  $mailers
     * @param  list<string>  $visited
     */
    private function mailerUsesUnsafeTransport(string $name, array $mailers, array $visited = []): bool
    {
        if (in_array($name, $visited, true)) {
            return true;
        }

        $mailer = $mailers[$name] ?? null;
        if (! is_array($mailer)) {
            return in_array($name, ['array', 'log'], true);
        }

        if (in_array($mailer['transport'] ?? $name, ['array', 'log'], true)) {
            return true;
        }

        $visited[] = $name;

        foreach ((array) ($mailer['mailers'] ?? []) as $fallback) {
            if (is_string($fallback) && $this->mailerUsesUnsafeTransport($fallback, $mailers, $visited)) {
                return true;
            }
        }

        return false;
    }
}
