<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une ligne par ligne de commande validée (événement sales.order_validated.v1).
        Schema::create('reporting_fact_sales', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('message_id', 64);
            $table->unsignedSmallInteger('line_no');
            $table->string('order_id', 64);
            $table->string('order_number', 64);
            $table->string('customer_id', 64)->nullable();
            $table->string('customer_name', 255);
            $table->string('product_id', 64)->nullable();
            $table->string('product_name', 255);
            $table->decimal('quantity', 14, 3);
            $table->decimal('amount_excl_tax', 14, 2);
            $table->char('currency', 3);
            $table->date('occurred_on');
            $table->timestampTz('recorded_at');

            // Un événement rejoué ne crée jamais une deuxième ligne.
            $table->unique(['message_id', 'line_no']);
            $table->index(['organization_id', 'occurred_on']);
            $table->index(['organization_id', 'customer_id']);
            $table->index(['organization_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_fact_sales');
    }
};
