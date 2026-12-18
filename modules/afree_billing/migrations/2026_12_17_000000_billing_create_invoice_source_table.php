<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreebilling_invoice_source', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('source_type', 16);
            $table->uuid('source_order_id');
            $table->timestampsTz();

            $table->unique(['organization_id', 'source_type', 'source_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreebilling_invoice_source');
    }
};
