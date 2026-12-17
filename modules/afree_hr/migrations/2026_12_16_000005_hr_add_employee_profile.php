<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_employees', function (Blueprint $table): void {
            // Informations personnelles
            $table->date('birth_date')->nullable();
            $table->string('birth_place', 120)->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('nationality', 80)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 80)->nullable();

            // Situation familiale
            $table->string('marital_status', 20)->nullable();
            $table->string('spouse_name', 160)->nullable();
            $table->string('spouse_phone', 50)->nullable();

            // Santé et contact d'urgence
            $table->string('blood_group', 8)->nullable();
            $table->text('allergies')->nullable();
            $table->text('chronic_conditions')->nullable();
            $table->string('disability', 255)->nullable();
            $table->text('medical_notes')->nullable();
            $table->string('emergency_contact_name', 160)->nullable();
            $table->string('emergency_contact_phone', 50)->nullable();
            $table->string('emergency_contact_relation', 80)->nullable();
            $table->string('health_insurance_number', 64)->nullable();
            $table->date('last_medical_checkup_date')->nullable();
            $table->string('doctor_name', 160)->nullable();
            $table->string('doctor_phone', 50)->nullable();
        });

        Schema::create('hr_employee_children', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('employee_id');
            $table->string('first_name', 120);
            $table->string('last_name', 120)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestampsTz();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->cascadeOnDelete();
            $table->index(['organization_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_employee_children');

        Schema::table('hr_employees', function (Blueprint $table): void {
            $table->dropColumn([
                'birth_date', 'birth_place', 'gender', 'nationality', 'address', 'city', 'country',
                'marital_status', 'spouse_name', 'spouse_phone',
                'blood_group', 'allergies', 'chronic_conditions', 'disability', 'medical_notes',
                'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation',
                'health_insurance_number', 'last_medical_checkup_date', 'doctor_name', 'doctor_phone',
            ]);
        });
    }
};
