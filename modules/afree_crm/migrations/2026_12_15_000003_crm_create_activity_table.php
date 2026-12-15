<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreecrm_activity', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            // An activity follows exactly one lead or one opportunity.
            $table->uuid('lead_id')->nullable();
            $table->uuid('opportunity_id')->nullable();
            $table->string('type', 32);
            $table->string('subject', 255);
            $table->text('description')->nullable();
            $table->timestampTz('due_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            // Same module: real foreign keys are allowed here.
            $table->foreign('lead_id')->references('id')->on('afreecrm_lead')->cascadeOnDelete();
            $table->foreign('opportunity_id')->references('id')->on('afreecrm_opportunity')->cascadeOnDelete();
            $table->index(['organization_id', 'lead_id']);
            $table->index(['organization_id', 'opportunity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreecrm_activity');
    }
};
