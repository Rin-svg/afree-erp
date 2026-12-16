<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreebilling_order_line', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('order_id');
            $table->uuid('product_id');
            $table->string('sku', 64);
            $table->string('name', 255);
            $table->uuid('unit_id')->nullable();
            $table->decimal('unit_price', 14, 2);
            $table->decimal('quantity', 14, 3);
            $table->decimal('received_quantity', 14, 3)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestampsTz();

            $table->foreign('order_id')->references('id')->on('afreebilling_order')->cascadeOnDelete();
            $table->index(['organization_id', 'order_id']);
            $table->index(['organization_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreebilling_order_line');
    }
};
