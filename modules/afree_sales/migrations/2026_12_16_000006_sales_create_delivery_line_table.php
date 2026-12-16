<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreesales_delivery_line', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('delivery_id');
            $table->uuid('order_line_id');
            $table->decimal('quantity', 14, 3);
            $table->timestampsTz();

            $table->foreign('delivery_id')->references('id')->on('afreesales_delivery')->cascadeOnDelete();
            $table->index(['organization_id', 'delivery_id']);
            $table->index(['organization_id', 'order_line_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreesales_delivery_line');
    }
};
