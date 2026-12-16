<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_team_members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('team_id')->index();
            $table->uuid('user_id')->index();
            $table->string('role', 48)->default('member');
            $table->timestampsTz();

            $table->unique(['organization_id', 'team_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_team_members');
    }
};
