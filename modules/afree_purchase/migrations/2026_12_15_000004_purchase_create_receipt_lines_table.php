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
        Schema::create('afreepurchase_receipt_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('receipt_id');
            $table->uuid('order_line_id');
            $table->decimal('quantity_received', 14, 3);
            $table->timestampsTz();

            // Same module: real foreign keys are allowed here.
            $table->foreign('receipt_id')->references('id')->on('afreepurchase_receipts')->cascadeOnDelete();
            $table->foreign('order_line_id')->references('id')->on('afreepurchase_order_lines')->restrictOnDelete();
            $table->index(['organization_id', 'order_line_id']);
        });

        // CHECK constraints are only added on PostgreSQL, so the migration
        // still runs on other drivers (for example SQLite in tests).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE afreepurchase_receipt_lines ADD CONSTRAINT afreepurchase_receipt_lines_quantity_chk '
                .'CHECK (quantity_received > 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepurchase_receipt_lines');
    }
};
