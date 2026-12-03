<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_settings', function (Blueprint $table): void {
            $table->uuid('organization_id');
            $table->string('module_id', 64);
            $table->string('key', 100);
            $table->json('value');
            $table->timestampsTz();
            $table->primary(['organization_id', 'module_id', 'key']);
            $table->foreign('organization_id')
                ->references('id')
                ->on('base_organizations')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_settings');
    }
};
