<?php

declare(strict_types=1);

namespace Afree\Catalog\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Application\Categories\ListCategories;
use Afree\Catalog\Application\Products\ArchiveProduct;
use Afree\Catalog\Application\Products\CreateProduct;
use Afree\Catalog\Application\Products\GetProduct;
use Afree\Catalog\Application\Products\ListProducts;
use Afree\Catalog\Application\Products\UpdateProduct;
use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Exceptions\ProductNotSellable;
use Afree\Catalog\Contracts\Services\PriceResolver;
use Afree\Catalog\Contracts\Services\ProductHistoryQuery;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\PriceCalculator;
use Afree\Catalog\Domain\ProductAlreadyArchived;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Domain\ProductType;
use Afree\Catalog\Http\ProductValidationRules;
use Afree\Catalog\Http\Web\Concerns\HandlesCatalogWeb;
use Afree\Catalog\Infrastructure\Category;
use Afree\Catalog\Infrastructure\Product;
use Afree\Catalog\Infrastructure\Promotion;
use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;
use Afree\Inventory\Contracts\Dto\StockLevelSummary;
use Afree\Inventory\Contracts\Services\StockQuery;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/** Product screens: list (table or kanban), form, detail with history. */
final class CatalogProductWebController
{
    use HandlesCatalogWeb;

    public function index(Request $request, ListProducts $listProducts, ListCategories $listCategories, Navigation $navigation, Authorizer $authorizer): View
    {
        /** @var array{q?: string|null, type?: string|null, status?: string|null, category_id?: string|null, view?: string|null} $filters */
        $filters = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'type' => ['sometimes', 'nullable', Rule::in(ProductType::values())],
            'status' => ['sometimes', 'nullable', Rule::in(ProductStatus::values())],
            'category_id' => ['sometimes', 'nullable', 'uuid'],
            'view' => ['sometimes', 'nullable', Rule::in(['list', 'kanban'])],
        ]);

        $activeFilters = [
            'q' => $filters['q'] ?? null,
            'type' => $filters['type'] ?? null,
            'status' => $filters['status'] ?? ProductStatus::Active->value,
            'category_id' => $filters['category_id'] ?? null,
        ];

        return $this->catalogView('products.index', $request, $navigation, $authorizer, [
            'products' => $listProducts([...$activeFilters, 'per_page' => 24])->withQueryString(),
            'filters' => $activeFilters,
            'displayMode' => $filters['view'] ?? 'list',
            'categories' => $listCategories(),
        ]);
    }

    public function create(Request $request, ListCategories $listCategories, Navigation $navigation, Authorizer $authorizer): View
    {
        return $this->catalogView('products.create', $request, $navigation, $authorizer, [
            'product' => null,
            ...$this->formOptions($listCategories),
        ]);
    }

    public function store(Request $request, CreateProduct $createProduct): RedirectResponse
    {
        $productData = $this->validatedProductData($request, ProductValidationRules::forCreation());

        try {
            $product = $createProduct($productData, $this->actorId($request));
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.products.show', ['product' => $product->id])->with('status', __('catalog::ui.messages.created'));
    }

    public function show(
        Request $request,
        string $product,
        GetProduct $getProduct,
        PriceResolver $priceResolver,
        PriceCalculator $priceCalculator,
        ProductHistoryQuery $productHistoryQuery,
        Navigation $navigation,
        Authorizer $authorizer,
        Container $container,
    ): View {
        $foundProduct = $getProduct($product);
        $taxRate = (string) $foundProduct->taxRate->rate;
        $salePrice = Money::of((string) $foundProduct->sale_price, $foundProduct->currency);

        $resolvedPrice = null;
        try {
            $resolvedPrice = $priceResolver->resolve(new PriceResolutionRequest($foundProduct->id, '1'));
        } catch (ProductNotSellable) {
        }

        $abilities = $this->abilities($request, $authorizer);

        // Onglet Stock du produit : lu à travers le contrat d'afree_inventory
        // quand le module est présent, sinon l'onglet n'affiche rien.
        $stockAvailable = $container->bound(StockQuery::class);
        /** @var list<StockLevelSummary> $stockLevels */
        $stockLevels = $stockAvailable ? $container->make(StockQuery::class)->levelsOf($foundProduct->id) : [];

        return $this->catalogView('products.show', $request, $navigation, $authorizer, [
            'product' => $foundProduct,
            'salePriceIncludingTax' => $priceCalculator->priceIncludingTax($salePrice, $taxRate)->amount(),
            'margin' => $salePrice->minus(Money::of((string) $foundProduct->cost_price, $foundProduct->currency))->amount(),
            'resolvedPrice' => $resolvedPrice,
            'variants' => Product::query()->where('parent_product_id', $foundProduct->id)->orderBy('name')->get(),
            'parentProduct' => $foundProduct->parent_product_id === null ? null : Product::query()->find($foundProduct->parent_product_id),
            'promotions' => Promotion::query()
                ->where('is_active', true)
                ->where('ends_on', '>=', now()->toDateString())
                ->where(static function ($targetQuery) use ($foundProduct): void {
                    $targetQuery->where('product_id', $foundProduct->id);

                    if ($foundProduct->category_id !== null) {
                        $targetQuery->orWhere('category_id', $foundProduct->category_id);
                    }
                })
                ->orderBy('starts_on')
                ->get(),
            'history' => $abilities['history'] ? $productHistoryQuery->historyOfProduct($foundProduct->id, 20) : [],
            'stockAvailable' => $stockAvailable,
            'stockLevels' => $stockLevels,
        ]);
    }

    public function edit(Request $request, string $product, GetProduct $getProduct, ListCategories $listCategories, Navigation $navigation, Authorizer $authorizer): View|RedirectResponse
    {
        $foundProduct = $getProduct($product);

        if ($foundProduct->status === ProductStatus::Archived->value) {
            return redirect()->route('catalog.products.show', ['product' => $foundProduct->id])
                ->withErrors(['catalog' => __('catalog::ui.messages.archived_read_only')]);
        }

        return $this->catalogView('products.edit', $request, $navigation, $authorizer, [
            'product' => $foundProduct,
            ...$this->formOptions($listCategories),
        ]);
    }

    public function update(Request $request, string $product, UpdateProduct $updateProduct): RedirectResponse
    {
        $productData = $this->validatedProductData($request, ProductValidationRules::forUpdate());

        try {
            $updateProduct($product, $productData, $this->actorId($request));
        } catch (CatalogInvalid|ProductAlreadyArchived $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.products.show', ['product' => $product])->with('status', __('catalog::ui.messages.updated'));
    }

    public function archive(Request $request, string $product, ArchiveProduct $archiveProduct): RedirectResponse
    {
        $archiveProduct($product, $this->actorId($request));

        return redirect()->route('catalog.products.show', ['product' => $product])->with('status', __('catalog::ui.messages.archived'));
    }

    /** @return array{units: Collection<int, Unit>, taxRates: Collection<int, TaxRate>, categories: list<array{category: Category, path: string, depth: int}>, parentProducts: Collection<int, Product>} */
    private function formOptions(ListCategories $listCategories): array
    {
        return [
            'units' => Unit::query()->orderBy('name')->get(),
            'taxRates' => TaxRate::query()->orderBy('code')->get(),
            'categories' => $listCategories(),
            'parentProducts' => Product::query()->whereNull('parent_product_id')->where('status', ProductStatus::Active->value)->orderBy('name')->get(),
        ];
    }

    /**
     * Accepts "30,00" as well as "30.00", and turns the characteristics text
     * area ("Poids: 25 kg" per line) into a key-value list.
     *
     * @param  array<string, list<mixed>>  $rules
     * @return array<string, mixed>
     */
    private function validatedProductData(Request $request, array $rules): array
    {
        $normalizedInput = [];
        foreach (['sale_price', 'cost_price'] as $moneyField) {
            if ($request->filled($moneyField)) {
                $normalizedInput[$moneyField] = str_replace([' ', ','], ['', '.'], (string) $request->input($moneyField));
            }
        }

        foreach (['category_id', 'parent_product_id', 'barcode', 'description'] as $optionalField) {
            if ($request->has($optionalField) && trim((string) $request->input($optionalField)) === '') {
                $normalizedInput[$optionalField] = null;
            }
        }

        if ($request->has('characteristics_text')) {
            $characteristics = [];
            foreach (preg_split('/\r\n|\n|\r/', (string) $request->input('characteristics_text')) ?: [] as $characteristicLine) {
                [$characteristicName, $characteristicValue] = array_pad(explode(':', $characteristicLine, 2), 2, '');
                if (trim($characteristicName) !== '' && trim($characteristicValue) !== '') {
                    $characteristics[trim($characteristicName)] = trim($characteristicValue);
                }
            }
            $normalizedInput['characteristics'] = $characteristics === [] ? null : $characteristics;
        }

        $request->merge($normalizedInput);

        /** @var array<string, mixed> $productData */
        $productData = $request->validate($rules);

        return $productData;
    }
}
