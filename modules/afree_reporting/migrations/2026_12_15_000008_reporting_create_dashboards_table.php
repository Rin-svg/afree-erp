<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reporting_dashboards', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            // Code du rôle à qui le tableau est destiné ; null = visible par tous.
            $table->string('role_code', 64)->nullable();
            $table->boolean('is_default')->default(false);
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->index(['organization_id', 'role_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_dashboards');
    }
};
