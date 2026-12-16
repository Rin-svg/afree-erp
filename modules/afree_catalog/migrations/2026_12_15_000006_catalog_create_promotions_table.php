<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_promotions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('name', 128);
            $table->uuid('product_id')->nullable();
            $table->uuid('category_id')->nullable();
            $table->decimal('discount_percent', 5, 2);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->foreign('product_id')->references('id')->on('catalog_products')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('catalog_categories')->cascadeOnDelete();
            $table->index(['organization_id', 'is_active', 'starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_promotions');
    }
};
