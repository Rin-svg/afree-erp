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
        Schema::create('afreepurchase_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('reference', 32);
            // Reference to afree_partners, checked through its PartnerDirectory
            // contract: no SQL foreign key across modules. The name is a
            // snapshot so the order keeps its history if the partner changes.
            $table->uuid('supplier_id');
            $table->string('supplier_name', 200);
            $table->string('status', 32)->default('draft');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->char('currency', 3);
            $table->date('expected_delivery_on')->nullable();
            $table->text('notes')->nullable();
            // Author of the order: the approver must be someone else.
            $table->uuid('created_by')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestampsTz();

            $table->unique(['organization_id', 'reference']);
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'supplier_id']);
        });

        // CHECK constraints are only added on PostgreSQL, so the migration
        // still runs on other drivers (for example SQLite in tests).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE afreepurchase_orders ADD CONSTRAINT afreepurchase_orders_status_chk '
                ."CHECK (status IN ('draft','pending_approval','approved','rejected',"
                ."'partially_received','received','cancelled'))"
            );
            DB::statement(
                'ALTER TABLE afreepurchase_orders ADD CONSTRAINT afreepurchase_orders_total_chk '
                .'CHECK (total_amount >= 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepurchase_orders');
    }
};
