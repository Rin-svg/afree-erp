<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_account_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('user_id')->index();
            $table->uuid('site_id')->nullable()->index();
            $table->uuid('department_id')->nullable()->index();
            $table->string('job_title', 120)->nullable();
            $table->string('status', 32)->default('active');
            $table->timestampsTz();

            $table->unique(['organization_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_account_assignments');
    }
};
