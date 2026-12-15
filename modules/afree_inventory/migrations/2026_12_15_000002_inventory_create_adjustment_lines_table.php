<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_adjustment_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->uuid('adjustment_id');
            $table->uuid('product_id');
            // Order in which the lines were counted.
            $table->unsignedSmallInteger('position');
            $table->decimal('counted_quantity', 14, 3);
            // Filled when the adjustment is validated.
            $table->decimal('expected_quantity', 14, 3)->nullable();
            $table->decimal('difference', 14, 3)->nullable();
            $table->timestampsTz();

            $table->foreign('adjustment_id')->references('id')->on('inventory_adjustments')->cascadeOnDelete();
            $table->unique(['adjustment_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustment_lines');
    }
};
