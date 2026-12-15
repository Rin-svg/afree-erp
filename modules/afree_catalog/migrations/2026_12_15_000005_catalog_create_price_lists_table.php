<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_price_lists', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('name', 128);
            $table->char('currency', 3);
            $table->uuid('customer_id')->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['organization_id', 'is_active', 'customer_id']);
        });

        Schema::create('catalog_price_list_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('price_list_id');
            $table->uuid('product_id');
            $table->decimal('minimum_quantity', 14, 3)->default(1);
            $table->decimal('unit_price', 14, 2);
            $table->timestampsTz();

            $table->foreign('price_list_id')->references('id')->on('catalog_price_lists')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('catalog_products')->cascadeOnDelete();
            $table->unique(['price_list_id', 'product_id', 'minimum_quantity']);
            $table->index(['organization_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_price_list_items');
        Schema::dropIfExists('catalog_price_lists');
    }
};
