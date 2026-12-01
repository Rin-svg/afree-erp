<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_modules', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('version', 32);
            $table->string('state', 16)->index();
            $table->json('manifest');
            $table->timestampTz('installed_at')->nullable();
            $table->timestampTz('activated_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('base_module_history', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('module_id', 64)->index();
            $table->string('action', 32);
            $table->string('version', 32);
            $table->json('context')->nullable();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_module_history');
        Schema::dropIfExists('base_modules');
    }
};
