<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Navigation\Navigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ModuleOverviewController
{
    public function demo(Request $request, Navigation $navigation): View
    {
        return $this->overview($request, $navigation, 'demo.name', 'demo.description');
    }

    public function demoProbes(Request $request, Navigation $navigation): View
    {
        return $this->overview($request, $navigation, 'demo.probes', 'demo.probes.description');
    }

    public function catalog(Request $request, Navigation $navigation): View
    {
        return $this->overview($request, $navigation, 'catalog.name', 'catalog.description');
    }

    public function partners(Request $request, Navigation $navigation): View
    {
        return $this->overview($request, $navigation, 'partners.name', 'partners.description');
    }

    public function inventory(Request $request, Navigation $navigation): View
    {
        return $this->overview($request, $navigation, 'inventory.name', 'inventory.description');
    }

    private function overview(Request $request, Navigation $navigation, string $titleKey, string $descriptionKey): View
    {
        $translations = __('modules');

        return view('modules.overview', [
            'navigation' => $navigation->for($request->user()),
            'title' => $translations[$titleKey],
            'description' => $translations[$descriptionKey],
        ]);
    }
}
