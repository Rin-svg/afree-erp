<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreepurchase_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('order_id');
            $table->string('reference', 32);
            $table->date('received_on');
            // Reference to the user who recorded the goods: no SQL foreign key
            // outside this module.
            $table->uuid('received_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            // Same module: a real foreign key is allowed here.
            $table->foreign('order_id')->references('id')->on('afreepurchase_orders')->cascadeOnDelete();
            $table->unique(['organization_id', 'reference']);
            $table->index(['organization_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepurchase_receipts');
    }
};
