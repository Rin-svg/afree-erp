<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Identifiants communs des événements et publication après commit. */
final class EventSupport
{
    public static function id(): string
    {
        return (string) Str::uuid();
    }

    public static function correlationId(): string
    {
        return (string) (request()->header('X-Correlation-Id') ?: Str::uuid());
    }

    public static function actorId(): ?string
    {
        return Auth::id() === null ? null : (string) Auth::id();
    }

    public static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }

    /** Publie l'événement seulement si la transaction en cours est validée. */
    public static function publishAfterCommit(object $event): void
    {
        DB::afterCommit(static fn () => event($event));
    }
}
