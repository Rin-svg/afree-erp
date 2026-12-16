<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une ligne par mouvement de stock (inventory.stock_movement_recorded.v1).
        // La quantité est signée : positive pour une entrée, négative pour une sortie.
        Schema::create('reporting_fact_stock_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('message_id', 64)->unique();
            $table->string('movement_id', 64);
            $table->string('product_id', 64);
            $table->string('product_name', 255);
            $table->string('warehouse_id', 64)->nullable();
            $table->string('movement_type', 16);
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->date('occurred_on');
            $table->timestampTz('recorded_at');

            $table->index(['organization_id', 'product_id']);
            $table->index(['organization_id', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_fact_stock_movements');
    }
};
