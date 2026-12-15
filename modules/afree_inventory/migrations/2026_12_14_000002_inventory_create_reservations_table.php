<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_reservations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->uuid('sales_order_id');
            $table->uuid('sales_order_line_id')->nullable();
            $table->uuid('product_id');
            $table->uuid('warehouse_id');
            $table->decimal('quantity', 14, 3);
            $table->string('status', 20);
            $table->string('refusal_reason', 255)->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('released_at')->nullable();
            $table->timestampsTz();

            $table->index(['organization_id', 'sales_order_id']);
            $table->index(['organization_id', 'warehouse_id', 'product_id', 'status'], 'inventory_reservations_stock_lookup');
        });

        // Une ligne de commande ne peut être réservée qu'une fois : le doublon
        // d'une demande de sales est refusé par la base, pas seulement par le code.
        DB::statement(
            'CREATE UNIQUE INDEX inventory_reservations_line_unique '
            .'ON inventory_reservations (organization_id, sales_order_line_id) '
            .'WHERE sales_order_line_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_reservations');
    }
};
