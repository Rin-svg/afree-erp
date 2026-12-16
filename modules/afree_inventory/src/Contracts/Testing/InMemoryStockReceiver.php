<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Testing;

use Afree\Inventory\Contracts\Dto\StockLine;
use Afree\Inventory\Contracts\Exceptions\InsufficientStock;
use Afree\Inventory\Contracts\Services\StockReceiver;
use Throwable;

/** Faux de StockReceiver : il note les demandes au lieu de toucher au stock. */
final class InMemoryStockReceiver implements StockReceiver
{
    /** @var array<string, true> productId => suivi actif */
    private array $trackedProducts = [];

    /** @var list<array{line: StockLine, sourceType: string, sourceId: string, actorId: ?string}> */
    private array $issuedLines = [];

    /** @var list<array{line: StockLine, sourceType: string, sourceId: string, actorId: ?string}> */
    private array $receivedLines = [];

    /** @var list<array{productId: string, reason: string}> */
    private array $stoppedProducts = [];

    private ?Throwable $nextIssueFailure = null;

    /** Fait échouer le prochain issue() avec cette erreur (ex. InsufficientStock) : sert à tester le chemin d'échec. */
    public function failNextIssueWith(Throwable $failure): self
    {
        $this->nextIssueFailure = $failure;

        return $this;
    }

    public function startTracking(string $productId): void
    {
        $this->trackedProducts[$productId] = true;
    }

    public function stopTracking(string $productId, string $reason): void
    {
        unset($this->trackedProducts[$productId]);
        $this->stoppedProducts[] = ['productId' => $productId, 'reason' => $reason];
    }

    public function issue(StockLine $line, string $sourceType, string $sourceId, ?string $actorId = null): void
    {
        if ($this->nextIssueFailure !== null) {
            $failure = $this->nextIssueFailure;
            $this->nextIssueFailure = null;

            throw $failure;
        }

        $this->issuedLines[] = [
            'line' => $line,
            'sourceType' => $sourceType,
            'sourceId' => $sourceId,
            'actorId' => $actorId,
        ];
    }

    public function receive(StockLine $line, string $sourceType, string $sourceId, ?string $actorId = null): void
    {
        $this->receivedLines[] = [
            'line' => $line,
            'sourceType' => $sourceType,
            'sourceId' => $sourceId,
            'actorId' => $actorId,
        ];
    }

    public function isTracking(string $productId): bool
    {
        return isset($this->trackedProducts[$productId]);
    }

    /** @return list<array{line: StockLine, sourceType: string, sourceId: string, actorId: ?string}> */
    public function issuedLines(): array
    {
        return $this->issuedLines;
    }

    /** @return list<array{line: StockLine, sourceType: string, sourceId: string, actorId: ?string}> */
    public function receivedLines(): array
    {
        return $this->receivedLines;
    }

    /** @return list<array{productId: string, reason: string}> */
    public function stoppedProducts(): array
    {
        return $this->stoppedProducts;
    }
}
