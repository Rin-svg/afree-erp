<?php

declare(strict_types=1);

namespace Afree\Catalog\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Application\Products\CompareProducts;
use Afree\Catalog\Application\Products\ImportProducts;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Http\Web\Concerns\HandlesCatalogWeb;
use Afree\Catalog\Infrastructure\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/** CSV import and product comparison screens. */
final class CatalogToolsWebController
{
    use HandlesCatalogWeb;

    public function importForm(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        return $this->catalogView('products.import', $request, $navigation, $authorizer, [
            'report' => session('import_report'),
        ]);
    }

    public function import(Request $request, ImportProducts $importProducts): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', 'max:2048'],
        ]);

        $uploadedFile = $request->file('file');
        $csvContent = $uploadedFile instanceof UploadedFile ? (string) $uploadedFile->get() : '';

        try {
            $importReport = $importProducts($csvContent, $this->actorId($request));
        } catch (CatalogInvalid $exception) {
            return $this->backWithCatalogError($exception);
        }

        return redirect()->route('catalog.import')->with('import_report', $importReport->toApiArray());
    }

    public function compare(Request $request, CompareProducts $compareProducts, Navigation $navigation, Authorizer $authorizer): View
    {
        $request->merge(['ids' => array_values(array_filter(
            (array) $request->input('ids', []),
            static fn (mixed $productId): bool => is_string($productId) && $productId !== '',
        ))]);

        /** @var array{ids?: list<string>} $input */
        $input = $request->validate([
            'ids' => ['sometimes', 'array', 'max:4'],
            'ids.*' => ['uuid'],
        ]);

        $selectedProductIds = array_values(array_unique($input['ids'] ?? []));
        $comparison = null;
        $comparisonError = null;

        if (count($selectedProductIds) >= CompareProducts::MINIMUM_PRODUCTS) {
            try {
                $comparison = $compareProducts($selectedProductIds);
            } catch (CatalogInvalid $exception) {
                $comparisonError = $exception->getMessage();
            }
        }

        return $this->catalogView('products.compare', $request, $navigation, $authorizer, [
            'selectableProducts' => Product::query()->where('status', ProductStatus::Active->value)->orderBy('name')->limit(500)->get(),
            'selectedProductIds' => $selectedProductIds,
            'comparison' => $comparison,
            'comparisonError' => $comparisonError,
        ]);
    }
}
