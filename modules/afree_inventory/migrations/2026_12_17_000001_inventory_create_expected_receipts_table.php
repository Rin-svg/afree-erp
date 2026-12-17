<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_expected_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->uuid('warehouse_id');
            $table->uuid('product_id');
            $table->decimal('quantity', 14, 3);
            // Référence libre du document d'origine (bon de commande fournisseur…).
            $table->string('reference', 64)->nullable();
            $table->date('expected_on')->nullable();
            // pending → received | cancelled. Seules les réceptions en attente
            // comptent dans le stock prévisionnel.
            $table->string('status', 16)->default('pending');
            $table->uuid('movement_id')->nullable();
            $table->timestampTz('received_at')->nullable();
            $table->uuid('received_by')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'warehouse_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_expected_receipts');
    }
};
