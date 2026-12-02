<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_probe_stats', function (Blueprint $table): void {
            $table->uuid('organization_id')->primary();
            $table->unsignedInteger('recorded');
            $table->timestampTz('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_probe_stats');
    }
};
