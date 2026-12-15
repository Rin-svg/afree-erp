<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreepurchase_order_line', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('order_id');
            // Product reference checked through the ProductQuery contract of
            // afree_catalog: no SQL foreign key across modules. The line keeps
            // a snapshot of the product at order time.
            $table->uuid('product_id');
            $table->string('sku', 64);
            $table->string('name', 255);
            $table->uuid('unit_id')->nullable();
            $table->decimal('unit_price', 14, 2);
            $table->decimal('quantity', 14, 3);
            $table->decimal('received_quantity', 14, 3)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestampsTz();

            // Same module: a real foreign key is allowed here.
            $table->foreign('order_id')->references('id')->on('afreepurchase_order')->cascadeOnDelete();
            $table->index(['organization_id', 'order_id']);
            $table->index(['organization_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepurchase_order_line');
    }
};
