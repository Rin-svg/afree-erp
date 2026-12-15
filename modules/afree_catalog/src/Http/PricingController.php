<?php

declare(strict_types=1);

namespace Afree\Catalog\Http;

use Afree\Catalog\Application\Pricing\CreatePriceList;
use Afree\Catalog\Application\Pricing\CreatePromotion;
use Afree\Catalog\Application\Pricing\SetPriceListItem;
use Afree\Catalog\Application\Pricing\StopPromotion;
use Afree\Catalog\Infrastructure\PriceList;
use Afree\Catalog\Infrastructure\PriceListItem;
use Afree\Catalog\Infrastructure\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Price lists (with quantity tiers) and dated promotions. */
final class PricingController
{
    use MapsCatalogErrors;

    public function priceLists(): JsonResponse
    {
        return new JsonResponse(['data' => PriceList::query()->with('items')->orderBy('name')->get()
            ->map(static fn (PriceList $priceList): array => $priceList->toApiArray())->values()->all()]);
    }

    public function showPriceList(string $priceList): JsonResponse
    {
        $foundPriceList = PriceList::query()->with('items')->find($priceList);

        if (! $foundPriceList instanceof PriceList) {
            throw new NotFoundHttpException('Liste de prix introuvable.');
        }

        return new JsonResponse(['data' => $foundPriceList->toApiArray()]);
    }

    public function storePriceList(Request $request, CreatePriceList $createPriceList): JsonResponse
    {
        /** @var array<string, mixed> $priceListData */
        $priceListData = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha'],
            'customer_id' => ['sometimes', 'nullable', 'uuid'],
            'valid_from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'valid_until' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $createdPriceList = $this->mapCatalogErrors(static fn (): PriceList => $createPriceList($priceListData));

        return new JsonResponse(['data' => $createdPriceList->toApiArray()], 201);
    }

    public function setPriceListItem(string $priceList, Request $request, SetPriceListItem $setPriceListItem): JsonResponse
    {
        /** @var array{product_id: string, minimum_quantity?: string, unit_price: string} $itemData */
        $itemData = $request->validate([
            'product_id' => ['required', 'uuid'],
            'minimum_quantity' => ['sometimes', 'regex:/^[0-9]{1,11}(?:\.[0-9]{1,3})?$/'],
            'unit_price' => ['required', 'string', ProductValidationRules::MONEY_PATTERN],
        ]);

        $priceListItem = $this->mapCatalogErrors(static fn (): PriceListItem => $setPriceListItem(
            $priceList,
            $itemData['product_id'],
            $itemData['minimum_quantity'] ?? '1',
            $itemData['unit_price'],
        ));

        return new JsonResponse(['data' => $priceListItem->toApiArray()]);
    }

    public function promotions(): JsonResponse
    {
        return new JsonResponse(['data' => Promotion::query()->orderByDesc('starts_on')->orderBy('name')->get()
            ->map(static fn (Promotion $promotion): array => $promotion->toApiArray())->values()->all()]);
    }

    public function storePromotion(Request $request, CreatePromotion $createPromotion): JsonResponse
    {
        /** @var array<string, mixed> $promotionData */
        $promotionData = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'product_id' => ['sometimes', 'nullable', 'uuid'],
            'category_id' => ['sometimes', 'nullable', 'uuid'],
            'discount_percent' => ['required', 'regex:/^(?:100(?:\.0{1,2})?|[0-9]{1,2}(?:\.[0-9]{1,2})?)$/', 'not_in:0,0.0,0.00'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d'],
        ]);

        $promotion = $this->mapCatalogErrors(static fn (): Promotion => $createPromotion($promotionData));

        return new JsonResponse(['data' => $promotion->toApiArray()], 201);
    }

    public function stopPromotion(string $promotion, StopPromotion $stopPromotion): JsonResponse
    {
        return new JsonResponse(['data' => $this->mapCatalogErrors(static fn (): Promotion => $stopPromotion($promotion))->toApiArray()]);
    }
}
