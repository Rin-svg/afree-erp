<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreebilling_receipt_line', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('receipt_id');
            $table->uuid('order_line_id');
            $table->decimal('quantity', 14, 3);
            $table->timestampsTz();

            $table->foreign('receipt_id')->references('id')->on('afreebilling_receipt')->cascadeOnDelete();
            $table->foreign('order_line_id')->references('id')->on('afreebilling_order_line')->cascadeOnDelete();
            $table->index(['organization_id', 'receipt_id']);
            $table->index(['organization_id', 'order_line_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreebilling_receipt_line');
    }
};
