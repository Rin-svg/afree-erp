<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreeservice_work_log', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('intervention_id');
            $table->uuid('recorded_by_user_id');
            $table->text('description');
            $table->unsignedInteger('duration_minutes');
            $table->timestampTz('recorded_at');
            $table->timestampsTz();

            $table->foreign('intervention_id')
                ->references('id')
                ->on('afreeservice_intervention')
                ->cascadeOnDelete();
            $table->index(['organization_id', 'intervention_id', 'recorded_at']);
        });

        Schema::create('afreeservice_material', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('intervention_id');
            $table->uuid('recorded_by_user_id');
            $table->string('label', 160);
            $table->decimal('quantity', 14, 3);
            $table->string('unit', 32)->nullable();
            $table->timestampTz('recorded_at');
            $table->timestampsTz();

            $table->foreign('intervention_id')
                ->references('id')
                ->on('afreeservice_intervention')
                ->cascadeOnDelete();
            $table->index(['organization_id', 'intervention_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreeservice_material');
        Schema::dropIfExists('afreeservice_work_log');
    }
};
