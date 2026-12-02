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
        Schema::create('base_roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->string('code', 64);
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->boolean('is_administrator')->default(false);
            $table->timestampsTz();

            $table->unique(['organization_id', 'code']);
            $table->foreign('organization_id')->references('id')->on('base_organizations')->restrictOnDelete();
        });

        Schema::create('base_role_permissions', function (Blueprint $table): void {
            $table->uuid('role_id');
            $table->string('permission_code', 128);

            $table->primary(['role_id', 'permission_code']);
            $table->index('permission_code');
            $table->foreign('role_id')->references('id')->on('base_roles')->cascadeOnDelete();
            $table->foreign('permission_code')->references('code')->on('base_permissions')->cascadeOnDelete();
        });

        Schema::create('base_user_roles', function (Blueprint $table): void {
            $table->uuid('user_id');
            $table->uuid('role_id');
            $table->timestampTz('created_at');

            $table->primary(['user_id', 'role_id']);
            $table->index('role_id');
            $table->foreign('user_id')->references('id')->on('base_users')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('base_roles')->cascadeOnDelete();
        });

        $now = now();
        DB::table('base_permissions')->insert([
            ['code' => 'base.roles.manage', 'module_id' => 'afree_base', 'label' => 'Gérer les rôles et leurs permissions', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'base.users.manage', 'module_id' => 'afree_base', 'label' => 'Gérer les comptes utilisateurs', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'base.audit.read', 'module_id' => 'afree_base', 'label' => "Consulter le journal d'audit", 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('base_user_roles');
        Schema::dropIfExists('base_role_permissions');
        Schema::dropIfExists('base_roles');
        DB::table('base_permissions')->where('module_id', 'afree_base')->delete();
    }
};
