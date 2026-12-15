<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreecrm_lead', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('name', 255);
            $table->string('company_name', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('source', 32)->default('other');
            $table->string('status', 32)->default('new');
            $table->text('notes')->nullable();
            // Reference to afree_partners, checked through its PartnerDirectory
            // contract: no SQL foreign key across modules.
            $table->uuid('partner_id')->nullable();
            $table->timestampTz('converted_at')->nullable();
            $table->string('disqualified_reason', 500)->nullable();
            $table->timestampsTz();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreecrm_lead');
    }
};
