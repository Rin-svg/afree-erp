<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reporting_widgets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('dashboard_id');
            $table->string('type', 16);
            $table->string('reference', 64);
            $table->string('title', 120)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->unsignedTinyInteger('width')->default(1);
            $table->timestampsTz();

            // Même module : une vraie clé étrangère est permise.
            $table->foreign('dashboard_id')->references('id')->on('reporting_dashboards')->cascadeOnDelete();
            $table->index(['dashboard_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_widgets');
    }
};
