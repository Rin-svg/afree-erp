<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\SalesOrder;

/**
 * Builds the selection lists shown in the sales web forms: active customers
 * from afree_partners (never suppliers), sellable products with their catalog
 * price from afree_catalog, and the known currencies of the organization.
 */
final class SalesFormOptions
{
    public function __construct(
        private readonly PartnerDirectory $partners,
        private readonly ProductQuery $products,
        private readonly SalesAmounts $amounts,
    ) {}

    /**
     * Active customers of the current organization. The current customer is
     * kept in the list even when archived or beyond the result limit.
     *
     * @return list<PartnerSummary>
     */
    public function customers(?string $currentCustomerId = null): array
    {
        $customers = $this->partners->searchCustomers(null, 100);

        if ($currentCustomerId !== null) {
            $known = array_map(static fn (PartnerSummary $customer): string => $customer->id, $customers);
            $current = $this->partners->lookup($currentCustomerId);

            if ($current !== null && ! in_array($current->id, $known, true)) {
                $customers[] = $current;
            }
        }

        return $customers;
    }

    /**
     * Currencies already used by the organization: default currency, sales
     * documents and catalog products, plus the given current currency.
     *
     * @return list<string>
     */
    public function currencies(?string $currentCurrency = null): array
    {
        $currencies = [$this->amounts->defaultCurrency()];

        foreach (Quote::query()->distinct()->pluck('currency') as $currency) {
            if (is_string($currency) && $currency !== '') {
                $currencies[] = strtoupper($currency);
            }
        }

        foreach (SalesOrder::query()->distinct()->pluck('currency') as $currency) {
            if (is_string($currency) && $currency !== '') {
                $currencies[] = strtoupper($currency);
            }
        }

        foreach ($this->products->search(null, 100) as $product) {
            $currencies[] = strtoupper($product->currency);
        }

        if ($currentCurrency !== null && preg_match('/^[A-Za-z]{3}$/', trim($currentCurrency)) === 1) {
            $currencies[] = strtoupper(trim($currentCurrency));
        }

        $currencies = array_values(array_unique($currencies));
        sort($currencies);

        return $currencies;
    }

    /** @return list<ProductSummary> */
    public function products(): array
    {
        return array_values(array_filter(
            $this->products->search(null, 100),
            static fn (ProductSummary $product): bool => $product->isSellable(),
        ));
    }
}
