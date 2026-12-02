<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_permissions', function (Blueprint $table): void {
            $table->string('code', 128)->primary();
            $table->string('module_id', 64)->index();
            $table->string('label', 200);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_permissions');
    }
};
