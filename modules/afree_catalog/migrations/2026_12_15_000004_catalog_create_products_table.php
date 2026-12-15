<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('sku', 64);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('type', 16);
            $table->string('status', 16)->default('active');
            $table->uuid('category_id')->nullable();
            $table->uuid('unit_id');
            $table->uuid('tax_rate_id');
            $table->decimal('sale_price', 14, 2);
            $table->decimal('cost_price', 14, 2)->default(0);
            $table->char('currency', 3);
            $table->string('barcode', 64)->nullable();
            $table->uuid('parent_product_id')->nullable();
            $table->json('characteristics')->nullable();
            $table->timestampsTz();

            $table->foreign('category_id')->references('id')->on('catalog_categories')->nullOnDelete();
            $table->foreign('unit_id')->references('id')->on('catalog_units')->restrictOnDelete();
            $table->foreign('tax_rate_id')->references('id')->on('catalog_tax_rates')->restrictOnDelete();
            $table->unique(['organization_id', 'sku']);
            $table->index(['organization_id', 'status', 'name']);
            $table->index(['organization_id', 'barcode']);
        });

        Schema::table('catalog_products', function (Blueprint $table): void {
            $table->foreign('parent_product_id')->references('id')->on('catalog_products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_products');
    }
};
