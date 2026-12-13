<?php

declare(strict_types=1);

use Afree\Base\Contracts\Navigation\Navigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', static function (Request $request, Navigation $navigation): View {
    return view('afree_ui_test::dashboard', [
        'navigation' => $navigation->for($request->user()),
    ]);
})->name('ui_test.dashboard');
