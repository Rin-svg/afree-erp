<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('base_users', function (Blueprint $table): void {
            $table->string('locale', 8)->nullable();
        });

        DB::table('base_permissions')->insert([
            'code' => 'base.organization.manage',
            'module_id' => 'afree_base',
            'label' => 'Gérer les paramètres de l’organisation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('base_permissions')->where('code', 'base.organization.manage')->delete();

        Schema::table('base_users', function (Blueprint $table): void {
            $table->dropColumn('locale');
        });
    }
};
