<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_organizations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 160);
            $table->string('legal_name', 200)->nullable();
            $table->char('currency', 3)->default('XAF');
            $table->string('locale', 8)->default('fr');
            $table->string('timezone', 64)->default('Africa/Douala');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_organizations');
    }
};
