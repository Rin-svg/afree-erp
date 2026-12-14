<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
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
        if (in_array(config('mail.default'), ['array', 'log'], true)) {
            $problems[] = 'MAIL_MAILER must deliver password recovery messages';
        }

        if ($problems !== []) {
            throw new LogicException('Unsafe production configuration: '.implode('; ', $problems).'.');
        }
    }
}
