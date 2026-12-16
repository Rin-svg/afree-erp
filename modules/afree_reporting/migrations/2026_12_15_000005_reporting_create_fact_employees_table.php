<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une ligne par employé créé (hr.employee_created.v1) : sert à l'indicateur des effectifs.
        Schema::create('reporting_fact_employees', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->string('message_id', 64)->unique();
            $table->string('employee_id', 64);
            $table->string('department', 120)->nullable();
            $table->date('hired_on');
            $table->timestampTz('recorded_at');

            $table->unique(['organization_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_fact_employees');
    }
};
