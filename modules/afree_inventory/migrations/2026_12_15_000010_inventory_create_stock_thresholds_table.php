<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_stock_thresholds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->uuid('warehouse_id');
            $table->uuid('product_id');
            $table->decimal('minimum_quantity', 14, 3);
            // True while the available quantity stays under the minimum: the
            // alert is sent once when the stock goes under, not at every movement.
            $table->boolean('is_below')->default(false);
            $table->decimal('last_available_quantity', 14, 3)->nullable();
            $table->timestampTz('last_alerted_at')->nullable();
            $table->timestampsTz();

            $table->unique(['organization_id', 'warehouse_id', 'product_id']);
            $table->index(['organization_id', 'is_below']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stock_thresholds');
    }
};
