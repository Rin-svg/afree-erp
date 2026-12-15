<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_contracts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->foreignUuid('employee_id')->constrained('hr_employees')->cascadeOnDelete();
            $t->string('type', 32);
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->text('base_salary');                // chiffré (cast encrypted)
            $t->char('currency', 3)->default('XAF');
            $t->string('status', 32)->default('active');
            $t->timestampsTz();
            $t->uuid('created_by')->nullable();
            $t->uuid('updated_by')->nullable();

            $t->index(['organization_id', 'employee_id', 'status']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE hr_contracts ADD CONSTRAINT hr_contracts_type_chk CHECK (type IN ('cdi','cdd','internship','consultant'))");
            DB::statement("ALTER TABLE hr_contracts ADD CONSTRAINT hr_contracts_status_chk CHECK (status IN ('active','ended'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_contracts');
    }
};
