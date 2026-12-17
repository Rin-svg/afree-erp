<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreebilling_payment', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('invoice_id');
            $table->string('number', 40);
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->string('method', 32);
            $table->string('reference', 120)->nullable();
            $table->date('received_on');
            $table->timestampsTz();

            $table->foreign('invoice_id')->references('id')->on('afreebilling_invoice')->cascadeOnDelete();
            $table->unique(['organization_id', 'number']);
            $table->index(['organization_id', 'invoice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreebilling_payment');
    }
};
