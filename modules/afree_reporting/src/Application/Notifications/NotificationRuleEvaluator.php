<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Notifications;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Notifications\NotificationSender;
use Afree\Base\Identity\User;
use Afree\Reporting\Application\Ingestion\PayloadReader;
use Afree\Reporting\Domain\NotificationRuleType;
use Afree\Reporting\Infrastructure\NotificationRule;
use Afree\Reporting\Notifications\ReportingAlert;
use Illuminate\Support\Carbon;

/**
 * Évalue les règles actives de l'organisation quand une alerte arrive
 * et prévient le destinataire de chaque règle déclenchée.
 */
final class NotificationRuleEvaluator
{
    public function __construct(
        private readonly NotificationSender $sender,
    ) {}

    /** inventory.stock_level_low.v1 : un produit passe sous son seuil d'alerte. */
    public function onStockLevelLow(EventEnvelope $event): int
    {
        $stock = PayloadReader::of($event);
        $productName = $stock->string('product_name');
        $available = $stock->decimal('available_quantity', 3);

        $triggered = 0;
        foreach ($this->activeRules(NotificationRuleType::StockBelowThreshold) as $rule) {
            // Sans seuil propre, la règle suit le seuil du module stock.
            if ($rule->threshold !== null && (float) $available >= (float) $rule->threshold) {
                continue;
            }

            $triggered += $this->notify(
                $rule,
                "Stock sous le seuil : {$productName}",
                "Le produit {$productName} n'a plus que {$available} unité(s) disponible(s).",
            );
        }

        return $triggered;
    }

    /** billing.invoice_overdue.v1 : une facture n'est pas payée à l'échéance. */
    public function onInvoiceOverdue(EventEnvelope $event): int
    {
        $invoice = PayloadReader::of($event);
        $number = $invoice->string('invoice_number');
        $customer = $invoice->string('customer_name');
        $amount = $invoice->decimal('amount_due');
        $currency = $invoice->currency();
        $dueOn = $invoice->date('due_on');

        $triggered = 0;
        foreach ($this->activeRules(NotificationRuleType::InvoiceOverdue) as $rule) {
            $triggered += $this->notify(
                $rule,
                "Facture en retard : {$number}",
                "La facture {$number} de {$customer} ({$amount} {$currency}) devait être payée le {$dueOn}.",
            );
        }

        return $triggered;
    }

    /** @return iterable<NotificationRule> */
    private function activeRules(NotificationRuleType $type): iterable
    {
        return NotificationRule::query()
            ->where('type', $type->value)
            ->where('is_active', true)
            ->orderBy('created_at')
            ->get();
    }

    private function notify(NotificationRule $rule, string $subject, string $message): int
    {
        $recipient = User::query()->whereKey($rule->recipient_user_id)->first();
        if ($recipient === null) {
            return 0;
        }

        $this->sender->send($recipient, new ReportingAlert($rule->name, $subject, $message));

        $rule->forceFill([
            'last_triggered_at' => Carbon::now(),
            'trigger_count' => $rule->trigger_count + 1,
        ])->save();

        return 1;
    }
}
