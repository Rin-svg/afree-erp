<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreepartners_contact', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('partner_id');
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('job_title', 100)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestampsTz();

            // Same module: a real foreign key is allowed here.
            $table->foreign('partner_id')->references('id')->on('afreepartners_partner')->cascadeOnDelete();
            $table->index(['organization_id', 'partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepartners_contact');
    }
};
