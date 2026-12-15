<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('parent_id')->nullable();
            $table->string('name', 128);
            $table->timestampsTz();

            $table->unique(['organization_id', 'parent_id', 'name']);
        });

        Schema::table('catalog_categories', function (Blueprint $table): void {
            $table->foreign('parent_id')->references('id')->on('catalog_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_categories');
    }
};
