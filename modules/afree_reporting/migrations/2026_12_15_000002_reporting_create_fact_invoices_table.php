<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une ligne par facture émise (billing.invoice_generated.v1), marquée en retard par billing.invoice_overdue.v1.
        Schema::create('reporting_fact_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('message_id', 64)->unique();
            $table->string('invoice_id', 64);
            $table->string('invoice_number', 64);
            $table->string('customer_id', 64)->nullable();
            $table->string('customer_name', 255);
            $table->date('issued_on');
            $table->date('due_on');
            $table->decimal('total_incl_tax', 14, 2);
            $table->char('currency', 3);
            $table->boolean('is_overdue')->default(false);
            $table->timestampTz('recorded_at');

            $table->unique(['organization_id', 'invoice_id']);
            $table->index(['organization_id', 'issued_on']);
            $table->index(['organization_id', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_fact_invoices');
    }
};
