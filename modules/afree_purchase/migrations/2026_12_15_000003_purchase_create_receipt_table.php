<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreepurchase_receipt', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('order_id');
            $table->string('number', 40);
            $table->timestampTz('received_at');
            $table->text('note')->nullable();
            $table->timestampsTz();

            // Same module: a real foreign key is allowed here.
            $table->foreign('order_id')->references('id')->on('afreepurchase_order')->cascadeOnDelete();
            $table->unique(['organization_id', 'number']);
            $table->index(['organization_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepurchase_receipt');
    }
};
