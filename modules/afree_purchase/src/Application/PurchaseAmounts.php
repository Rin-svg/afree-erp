<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Money\MoneyException;
use Afree\Base\Contracts\Settings\ModuleSettings;
use Afree\Purchase\Domain\PurchaseInvalid;

/**
 * Turns user input into Money and quantity values: decimal strings only,
 * two decimals for amounts, three for quantities, never negative and never
 * a float. Without an explicit currency, the purchase default currency
 * (module setting "default_currency", XAF otherwise) applies.
 */
final class PurchaseAmounts
{
    public const string DEFAULT_CURRENCY = 'XAF';

    public function __construct(private readonly ModuleSettings $settings) {}

    public function defaultCurrency(): string
    {
        $currency = $this->settings->get('afree_purchase', 'default_currency', self::DEFAULT_CURRENCY);

        return is_string($currency) && preg_match('/^[A-Za-z]{3}$/', $currency) === 1
            ? strtoupper($currency)
            : self::DEFAULT_CURRENCY;
    }

    /** @throws PurchaseInvalid */
    public function currency(mixed $currency): string
    {
        if ($currency === null || $currency === '') {
            return $this->defaultCurrency();
        }

        if (! is_string($currency) || preg_match('/^[A-Za-z]{3}$/', trim($currency)) !== 1) {
            throw PurchaseInvalid::invalidAmount('devise invalide.');
        }

        return strtoupper(trim($currency));
    }

    /** @throws PurchaseInvalid */
    public function money(mixed $amount, string $currency): Money
    {
        $currency = $this->currency($currency);
        $amount = $amount === null || $amount === '' ? '0' : $amount;

        if (! is_string($amount) && ! is_int($amount) && ! is_float($amount)) {
            throw PurchaseInvalid::invalidAmount('valeur non numérique.');
        }

        try {
            $money = Money::of(is_float($amount) ? number_format($amount, 2, '.', '') : $amount, $currency);
        } catch (MoneyException $e) {
            throw PurchaseInvalid::invalidAmount($e->getMessage());
        }

        if ($money->isNegative()) {
            throw PurchaseInvalid::invalidAmount('un montant ne peut pas être négatif.');
        }

        return $money;
    }

    /** @throws PurchaseInvalid */
    public function quantity(mixed $quantity): string
    {
        if ($quantity === null || $quantity === '') {
            throw PurchaseInvalid::invalidQuantity('valeur obligatoire.');
        }

        if (is_float($quantity)) {
            $quantity = number_format($quantity, 3, '.', '');
        }

        if (! is_string($quantity) && ! is_int($quantity)) {
            throw PurchaseInvalid::invalidQuantity('valeur non numérique.');
        }

        $value = trim((string) $quantity);

        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,3})?$/', $value) !== 1) {
            throw PurchaseInvalid::invalidQuantity('trois décimales au plus, séparateur « . ».');
        }

        $normalized = bcadd($value, '0', 3);

        if (bccomp($normalized, '0', 3) <= 0) {
            throw PurchaseInvalid::invalidQuantity('une quantité doit être strictement positive.');
        }

        if (strlen(explode('.', $normalized)[0]) > 11) {
            throw PurchaseInvalid::invalidQuantity('quantité trop grande.');
        }

        return $normalized;
    }
}
