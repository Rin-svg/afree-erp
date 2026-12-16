<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreesales_order', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('number', 40);
            $table->uuid('customer_id');
            $table->string('customer_name', 255);
            $table->uuid('quote_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->string('stock_status', 16)->default('not_required');
            $table->char('currency', 3);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->date('expected_delivery_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestampTz('validated_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampsTz();

            $table->unique(['organization_id', 'number']);
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'customer_id']);
            $table->index(['organization_id', 'quote_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreesales_order');
    }
};
