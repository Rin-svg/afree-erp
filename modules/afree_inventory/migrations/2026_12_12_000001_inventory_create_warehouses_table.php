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
        Schema::create('inventory_warehouses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->string('code', 32);
            $table->string('name', 200);
            $table->string('address', 500)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();

            $table->index(['organization_id', 'name']);
        });

        // Un code d'entrepôt est unique par organisation parmi les entrepôts non supprimés.
        DB::statement(
            'CREATE UNIQUE INDEX inventory_warehouses_org_code_unique '
            .'ON inventory_warehouses (organization_id, code) WHERE deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_warehouses');
    }
};
