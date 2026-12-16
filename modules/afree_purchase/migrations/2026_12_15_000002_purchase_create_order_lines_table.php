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
        Schema::create('afreepurchase_order_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('order_id');
            // Reference to afree_catalog: no SQL foreign key across modules.
            $table->uuid('product_id')->nullable();
            $table->string('description', 500);
            $table->decimal('quantity_ordered', 14, 3);
            $table->decimal('quantity_received', 14, 3)->default(0);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestampsTz();

            // Same module: a real foreign key is allowed here.
            $table->foreign('order_id')
                ->references('id')
                ->on('afreepurchase_orders')
                ->cascadeOnDelete();

            $table->index(['organization_id', 'order_id']);
            $table->index(['organization_id', 'product_id']);
        });

        // CHECK constraints are only added on PostgreSQL.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE afreepurchase_order_lines ADD CONSTRAINT afreepurchase_order_lines_quantity_chk '
                .'CHECK (quantity_ordered > 0 AND quantity_received >= 0 AND quantity_received <= quantity_ordered)'
            );

            DB::statement(
                'ALTER TABLE afreepurchase_order_lines ADD CONSTRAINT afreepurchase_order_lines_price_chk '
                .'CHECK (unit_price >= 0 AND line_total >= 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepurchase_order_lines');
    }
};
