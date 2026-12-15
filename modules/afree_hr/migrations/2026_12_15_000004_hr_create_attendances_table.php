<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_attendances', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('employee_id');
            $table->date('work_date');
            $table->string('status', 32);
            // Heures au format HH:MM, en texte pour rester identique sur PostgreSQL et SQLite.
            $table->string('check_in', 5)->nullable();
            $table->string('check_out', 5)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestampsTz();

            $table->foreign('employee_id')->references('id')->on('hr_employees');
            $table->unique(['organization_id', 'employee_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_attendances');
    }
};
