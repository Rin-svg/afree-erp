<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historique des rapports lancés et exportés.
        Schema::create('reporting_report_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('report_code', 64);
            $table->string('status', 16);
            $table->string('format', 8)->nullable();
            $table->json('filters');
            $table->unsignedInteger('row_count')->default(0);
            $table->uuid('requested_by')->nullable();
            $table->timestampTz('ran_at');

            $table->index(['organization_id', 'report_code', 'ran_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_report_runs');
    }
};
