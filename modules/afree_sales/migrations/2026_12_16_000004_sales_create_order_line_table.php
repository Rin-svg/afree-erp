<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreesales_order_line', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('order_id');
            $table->uuid('product_id');
            $table->string('sku', 64);
            $table->string('name', 255);
            $table->uuid('unit_id')->nullable();
            $table->uuid('warehouse_id')->nullable();
            $table->boolean('is_storable')->default(false);
            $table->decimal('quantity', 14, 3);
            $table->decimal('delivered_quantity', 14, 3)->default(0);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->decimal('total_excl_tax', 14, 2);
            $table->decimal('total_tax', 14, 2);
            $table->decimal('total_incl_tax', 14, 2);
            $table->string('reservation_status', 16)->default('none');
            $table->timestampsTz();

            $table->foreign('order_id')->references('id')->on('afreesales_order')->cascadeOnDelete();
            $table->index(['organization_id', 'order_id']);
            $table->index(['organization_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreesales_order_line');
    }
};
