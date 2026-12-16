<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_employees', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('matricule', 32);
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('job_title', 120)->nullable();
            // Département en texte libre tant que afree_org n'existe pas ;
            // department_id servira à le relier au module afree_org.
            $table->string('department', 120)->nullable();
            $table->string('department_id', 64)->nullable();
            $table->date('hire_date');
            $table->string('contract_type', 32);
            $table->string('status', 32)->default('active');
            $table->date('termination_date')->nullable();
            $table->string('termination_reason', 255)->nullable();
            $table->uuid('user_id')->nullable();
            $table->timestampsTz();

            $table->unique(['organization_id', 'matricule']);
            $table->index(['organization_id', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_employees');
    }
};
