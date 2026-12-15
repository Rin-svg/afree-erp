<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une ligne par paiement reçu (billing.payment_received.v1).
        Schema::create('reporting_fact_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('message_id', 64)->unique();
            $table->string('payment_id', 64);
            $table->string('invoice_id', 64)->nullable();
            $table->string('customer_id', 64)->nullable();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->date('received_on');
            $table->timestampTz('recorded_at');

            $table->index(['organization_id', 'received_on']);
            $table->index(['organization_id', 'invoice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_fact_payments');
    }
};
