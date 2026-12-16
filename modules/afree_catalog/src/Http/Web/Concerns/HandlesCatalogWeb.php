<?php

declare(strict_types=1);

namespace Afree\Catalog\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\ProductAlreadyArchived;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait HandlesCatalogWeb
{
    /**
     * @return array{read: bool, create: bool, update: bool, archive: bool, import: bool, categories: bool, prices: bool, references: bool, history: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'read' => $authorizer->allows($user, 'catalog.product.read'),
            'create' => $authorizer->allows($user, 'catalog.product.create'),
            'update' => $authorizer->allows($user, 'catalog.product.update'),
            'archive' => $authorizer->allows($user, 'catalog.product.archive'),
            'import' => $authorizer->allows($user, 'catalog.product.import'),
            'categories' => $authorizer->allows($user, 'catalog.category.manage'),
            'prices' => $authorizer->allows($user, 'catalog.price.update'),
            'references' => $authorizer->allows($user, 'catalog.taxrate.manage'),
            'history' => $authorizer->allows($user, 'catalog.history.read'),
        ];
    }

    /** @return list<MenuItem> */
    protected function navigation(Request $request, Navigation $navigation): array
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        /** @var list<MenuItem> $menuItems */
        $menuItems = $navigation->for($user);

        return $menuItems;
    }

    /** @param array<string, mixed> $viewData */
    protected function catalogView(string $viewName, Request $request, Navigation $navigation, Authorizer $authorizer, array $viewData): View
    {
        /** @var view-string $fullViewName */
        $fullViewName = 'catalog::'.$viewName;

        return view($fullViewName, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            ...$viewData,
        ]);
    }

    protected function backWithCatalogError(CatalogInvalid|ProductAlreadyArchived $exception): RedirectResponse
    {
        $field = $exception instanceof CatalogInvalid ? $exception->field : 'catalog';

        return back()->withInput()->withErrors([$field => $exception->getMessage()]);
    }

    protected function actorId(Request $request): ?string
    {
        $userId = $request->user()?->getAuthIdentifier();

        return $userId === null ? null : (string) $userId;
    }
}
