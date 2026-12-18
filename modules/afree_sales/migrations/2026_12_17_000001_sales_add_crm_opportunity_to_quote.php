<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remembers the CRM opportunity a quote was prepared from (event
 * crm.opportunity_won.v1). Reference by UUID only: no SQL foreign key across
 * modules.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('afreesales_quote', function (Blueprint $table): void {
            $table->uuid('crm_opportunity_id')->nullable();
            $table->index(['organization_id', 'crm_opportunity_id']);
        });
    }

    public function down(): void
    {
        Schema::table('afreesales_quote', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'crm_opportunity_id']);
            $table->dropColumn('crm_opportunity_id');
        });
    }
};
