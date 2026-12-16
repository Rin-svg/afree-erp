<?php

declare(strict_types=1);

use Afree\Org\Http\Middleware\SecurityHeaders;
use Afree\Org\Http\Web\OrgWebController;
use Illuminate\Support\Facades\Route;

Route::middleware([SecurityHeaders::class])->group(static function (): void {
    Route::get('/', [OrgWebController::class, 'index'])
        ->middleware('can:org.site.read')
        ->name('org.web.index');
});
