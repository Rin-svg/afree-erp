<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreebilling_invoice', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('number', 40);
            $table->string('source_type', 16);
            $table->uuid('source_order_id');
            $table->uuid('counterparty_id');
            $table->string('counterparty_name', 255);
            $table->string('status', 16)->default('draft');
            $table->string('quantity_basis', 16);
            $table->char('currency', 3);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->date('issued_on')->nullable();
            $table->date('due_on');
            $table->text('notes')->nullable();
            $table->timestampTz('validated_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();

            $table->unique(['organization_id', 'number']);
            $table->index(['organization_id', 'source_type', 'source_order_id']);
            $table->index(['organization_id', 'status', 'due_on']);
            $table->index(['organization_id', 'counterparty_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreebilling_invoice');
    }
};
