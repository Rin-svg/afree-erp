<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_stock_levels', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->uuid('product_id');
            $t->uuid('warehouse_id');
            $t->decimal('quantity_on_hand', 14, 3)->default(0);
            $t->decimal('quantity_reserved', 14, 3)->default(0);
            $t->timestampsTz();
            $t->unique(['organization_id', 'product_id', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stock_levels');
    }
};
