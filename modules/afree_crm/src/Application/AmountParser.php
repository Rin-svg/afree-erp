<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Money\MoneyException;
use Afree\Base\Contracts\Settings\ModuleSettings;
use Afree\Crm\Domain\CrmInvalid;

/**
 * Turns user input into a Money value: decimal strings only, two decimals at
 * most, never negative. Without an explicit currency, the CRM default
 * currency (module setting "default_currency", XAF otherwise) applies.
 */
final class AmountParser
{
    public const string DEFAULT_CURRENCY = 'XAF';

    public function __construct(private readonly ModuleSettings $settings) {}

    public function defaultCurrency(): string
    {
        $currency = $this->settings->get('afree_crm', 'default_currency', self::DEFAULT_CURRENCY);

        return is_string($currency) && preg_match('/^[A-Za-z]{3}$/', $currency) === 1
            ? strtoupper($currency)
            : self::DEFAULT_CURRENCY;
    }

    /** @throws CrmInvalid */
    public function parse(mixed $amount, mixed $currency): Money
    {
        $currency = is_string($currency) && $currency !== '' ? $currency : $this->defaultCurrency();
        $amount = $amount === null || $amount === '' ? '0' : $amount;

        if (! is_string($amount) && ! is_int($amount) && ! is_float($amount)) {
            throw CrmInvalid::invalidAmount('valeur non numérique.');
        }

        try {
            $money = Money::of(is_float($amount) ? number_format($amount, 2, '.', '') : $amount, $currency);
        } catch (MoneyException $e) {
            throw CrmInvalid::invalidAmount($e->getMessage());
        }

        if ($money->isNegative()) {
            throw CrmInvalid::invalidAmount('un montant ne peut pas être négatif.');
        }

        return $money;
    }
}
