<?php

declare(strict_types=1);

namespace Afree\Catalog\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Application\Categories\ListCategories;
use Afree\Catalog\Application\Categories\SaveCategory;
use Afree\Catalog\Application\Pricing\CreatePriceList;
use Afree\Catalog\Application\Pricing\CreatePromotion;
use Afree\Catalog\Application\Pricing\SetPriceListItem;
use Afree\Catalog\Application\Pricing\StopPromotion;
use Afree\Catalog\Application\References\CreateTaxRate;
use Afree\Catalog\Application\References\CreateUnit;
use Afree\Catalog\Application\References\InstallDefaultReferences;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Http\ProductValidationRules;
use Afree\Catalog\Http\Web\Concerns\HandlesCatalogWeb;
use Afree\Catalog\Infrastructure\PriceList;
use Afree\Catalog\Infrastructure\Product;
use Afree\Catalog\Infrastructure\Promotion;
use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Categories, pricing (price lists and promotions) and references (units, VAT). */
final class CatalogSetupWebController
{
    use HandlesCatalogWeb;

    public function categories(Request $request, ListCategories $listCategories, Navigation $navigation, Authorizer $authorizer): View
    {
        return $this->catalogView('setup.categories', $request, $navigation, $authorizer, [
            'categories' => $listCategories(),
        ]);
    }

    public function storeCategory(Request $request, SaveCategory $saveCategory): RedirectResponse
    {
        /** @var array{name: string, parent_id?: string|null} $categoryData */
        $categoryData = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'parent_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        try {
            $saveCategory(null, $categoryData['name'], $categoryData['parent_id'] ?? null);
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.categories')->with('status', __('catalog::ui.messages.category_saved'));
    }

    public function pricing(Request $request, ListCategories $listCategories, Navigation $navigation, Authorizer $authorizer): View
    {
        return $this->catalogView('setup.pricing', $request, $navigation, $authorizer, [
            'priceLists' => PriceList::query()->with(['items.product'])->orderBy('name')->get(),
            'promotions' => Promotion::query()->orderByDesc('is_active')->orderByDesc('starts_on')->get(),
            'products' => Product::query()->where('status', ProductStatus::Active->value)->orderBy('name')->limit(500)->get(),
            'productNamesById' => Product::query()->pluck('name', 'id')->all(),
            'categories' => $listCategories(),
            'today' => now()->toDateString(),
        ]);
    }

    public function storePriceList(Request $request, CreatePriceList $createPriceList): RedirectResponse
    {
        /** @var array<string, mixed> $priceListData */
        $priceListData = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha'],
            'customer_id' => ['sometimes', 'nullable', 'uuid'],
            'valid_from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'valid_until' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);

        try {
            $createPriceList($priceListData);
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.pricing')->with('status', __('catalog::ui.messages.price_list_created'));
    }

    public function storePriceListItem(Request $request, string $priceList, SetPriceListItem $setPriceListItem): RedirectResponse
    {
        $request->merge(['unit_price' => str_replace([' ', ','], ['', '.'], (string) $request->input('unit_price'))]);

        /** @var array{product_id: string, minimum_quantity?: string|null, unit_price: string} $itemData */
        $itemData = $request->validate([
            'product_id' => ['required', 'uuid'],
            'minimum_quantity' => ['sometimes', 'nullable', 'regex:/^[0-9]{1,11}(?:\.[0-9]{1,3})?$/'],
            'unit_price' => ['required', 'string', ProductValidationRules::MONEY_PATTERN],
        ]);

        try {
            $setPriceListItem($priceList, $itemData['product_id'], $itemData['minimum_quantity'] ?? '1', $itemData['unit_price']);
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        } catch (ProductNotFound $exception) {
            return back()->withInput()->withErrors(['product_id' => $exception->getMessage()]);
        }

        return redirect()->route('catalog.pricing')->with('status', __('catalog::ui.messages.price_saved'));
    }

    public function storePromotion(Request $request, CreatePromotion $createPromotion): RedirectResponse
    {
        $request->merge(['discount_percent' => str_replace(',', '.', (string) $request->input('discount_percent'))]);

        /** @var array<string, mixed> $promotionData */
        $promotionData = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'product_id' => ['sometimes', 'nullable', 'uuid'],
            'category_id' => ['sometimes', 'nullable', 'uuid'],
            'discount_percent' => ['required', 'regex:/^(?:100(?:\.0{1,2})?|[0-9]{1,2}(?:\.[0-9]{1,2})?)$/', 'not_in:0,0.0,0.00'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d'],
        ]);

        try {
            $createPromotion($promotionData);
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.pricing')->with('status', __('catalog::ui.messages.promotion_created'));
    }

    public function stopPromotion(string $promotion, StopPromotion $stopPromotion): RedirectResponse
    {
        try {
            $stopPromotion($promotion);
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.pricing')->with('status', __('catalog::ui.messages.promotion_stopped'));
    }

    public function settings(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        return $this->catalogView('setup.settings', $request, $navigation, $authorizer, [
            'units' => Unit::query()->orderBy('code')->get(),
            'taxRates' => TaxRate::query()->orderBy('code')->get(),
        ]);
    }

    public function storeUnit(Request $request, CreateUnit $createUnit): RedirectResponse
    {
        /** @var array{code: string, name: string, symbol?: string|null, decimals?: int|string|null} $unitData */
        $unitData = $request->validate([
            'code' => ['required', 'string', 'max:16', 'alpha_dash'],
            'name' => ['required', 'string', 'max:64'],
            'symbol' => ['sometimes', 'nullable', 'string', 'max:16'],
            'decimals' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3'],
        ]);

        try {
            $createUnit($unitData['code'], $unitData['name'], $unitData['symbol'] ?? null, (int) ($unitData['decimals'] ?? 0));
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.settings')->with('status', __('catalog::ui.messages.unit_created'));
    }

    public function storeTaxRate(Request $request, CreateTaxRate $createTaxRate): RedirectResponse
    {
        $request->merge(['rate' => str_replace(',', '.', (string) $request->input('rate'))]);

        /** @var array{code: string, name: string, rate: string} $taxRateData */
        $taxRateData = $request->validate([
            'code' => ['required', 'string', 'max:16', 'alpha_dash'],
            'name' => ['required', 'string', 'max:64'],
            'rate' => ['required', 'string', 'regex:/^(?:100(?:\.0{1,4})?|[0-9]{1,2}(?:\.[0-9]{1,4})?)$/'],
        ]);

        try {
            $createTaxRate($taxRateData['code'], $taxRateData['name'], $taxRateData['rate'], $request->boolean('is_default'));
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.settings')->with('status', __('catalog::ui.messages.tax_rate_created'));
    }

    public function installDefaults(InstallDefaultReferences $installDefaultReferences): RedirectResponse
    {
        $installDefaultReferences();

        return redirect()->route('catalog.settings')->with('status', __('catalog::ui.messages.defaults_installed'));
    }
}
