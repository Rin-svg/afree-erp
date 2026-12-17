<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who follows each record: the owner of a lead or an opportunity, the user an
 * activity is assigned to. User ids belong to the core (base_users): no SQL foreign key across packages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('afreecrm_lead', function (Blueprint $table): void {
            $table->uuid('owner_user_id')->nullable();
            $table->index(['organization_id', 'owner_user_id']);
        });

        Schema::table('afreecrm_opportunity', function (Blueprint $table): void {
            $table->uuid('owner_user_id')->nullable();
            $table->index(['organization_id', 'owner_user_id']);
        });

        Schema::table('afreecrm_activity', function (Blueprint $table): void {
            $table->uuid('assigned_user_id')->nullable();
            $table->index(['organization_id', 'assigned_user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('afreecrm_activity', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'assigned_user_id']);
            $table->dropColumn('assigned_user_id');
        });

        Schema::table('afreecrm_opportunity', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'owner_user_id']);
            $table->dropColumn('owner_user_id');
        });

        Schema::table('afreecrm_lead', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'owner_user_id']);
            $table->dropColumn('owner_user_id');
        });
    }
};
