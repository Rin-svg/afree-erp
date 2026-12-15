<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreecrm_opportunity', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('title', 255);
            $table->uuid('lead_id')->nullable();
            // Reference to afree_partners, checked through its PartnerDirectory
            // contract: no SQL foreign key across modules.
            $table->uuid('partner_id')->nullable();
            $table->string('stage', 32)->default('prospecting');
            $table->decimal('amount', 14, 2)->default(0);
            $table->char('currency', 3);
            $table->unsignedSmallInteger('probability')->default(10);
            $table->date('expected_close_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->string('lost_reason', 500)->nullable();
            $table->timestampsTz();

            // Same module: a real foreign key is allowed here.
            $table->foreign('lead_id')->references('id')->on('afreecrm_lead')->nullOnDelete();
            $table->index(['organization_id', 'stage']);
            $table->index(['organization_id', 'partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreecrm_opportunity');
    }
};
