<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Navigation\Navigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class DashboardController
{
    public function __invoke(Request $request, Navigation $navigation): View
    {
        return view('dashboard', [
            'navigation' => $navigation->for($request->user()),
        ]);
    }
}
