<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->uuid('product_id');
            $t->uuid('warehouse_id');
            $t->string('type', 32);
            $t->decimal('quantity_delta', 14, 3);
            $t->string('source_type', 64)->nullable();
            $t->uuid('source_id')->nullable();
            $t->timestampTz('created_at');
            $t->uuid('created_by')->nullable();
            $t->index(['organization_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
