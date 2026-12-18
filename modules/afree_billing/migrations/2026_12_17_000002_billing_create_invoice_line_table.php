<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreebilling_invoice_line', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('invoice_id');
            $table->uuid('source_line_id');
            $table->uuid('product_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('tax_total', 14, 2);
            $table->decimal('total', 14, 2);
            $table->timestampsTz();

            $table->foreign('invoice_id')->references('id')->on('afreebilling_invoice')->cascadeOnDelete();
            $table->index(['organization_id', 'invoice_id']);
            $table->index(['organization_id', 'source_line_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreebilling_invoice_line');
    }
};
