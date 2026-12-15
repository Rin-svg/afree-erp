<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreeservice_intervention', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('partner_id')->index();
            $table->uuid('technician_id')->nullable()->index();
            $table->uuid('created_by_user_id');
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->text('completion_summary')->nullable();
            $table->string('status', 24)->default('planned');
            $table->timestampTz('scheduled_at')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->string('customer_approval_name', 160)->nullable();
            $table->uuid('customer_approved_by_user_id')->nullable();
            $table->timestampTz('customer_approved_at')->nullable();
            $table->timestampsTz();

            $table->index(['organization_id', 'status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreeservice_intervention');
    }
};
