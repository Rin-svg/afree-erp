<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_product_history', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('message_id', 64)->unique();
            $table->uuid('product_id');
            $table->string('sku', 64);
            $table->string('action', 32);
            $table->json('field_changes');
            $table->decimal('sale_price_after', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->timestampTz('occurred_at');
            $table->uuid('actor_id')->nullable();
            $table->string('correlation_id', 64)->nullable();

            $table->index(['organization_id', 'product_id', 'occurred_at']);
            $table->index(['organization_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_product_history');
    }
};
