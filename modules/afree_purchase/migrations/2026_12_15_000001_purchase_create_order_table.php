<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreepurchase_order', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('number', 40);
            // References checked through public contracts of afree_partners and
            // afree_catalog: no SQL foreign key across modules.
            $table->uuid('supplier_id');
            $table->string('status', 32)->default('draft');
            $table->char('currency', 3);
            $table->decimal('total', 14, 2)->default(0);
            $table->date('expected_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('rejected_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('received_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();

            $table->unique(['organization_id', 'number']);
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepurchase_order');
    }
};
