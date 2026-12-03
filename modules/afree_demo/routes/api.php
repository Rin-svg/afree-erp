<?php

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_demo',
        'status' => 'active',
    ],
])->name('demo.health');

Route::middleware(['auth', 'can:demo.probe.read'])
    ->get('/probes', static fn (OrganizationContext $organizations): array => [
        'data' => [
            'count' => DB::table('demo_probe')->where('organization_id', $organizations->require())->count(),
        ],
    ])
    ->name('demo.probes');
