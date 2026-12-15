<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_leave_requests', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->foreignUuid('employee_id')->constrained('hr_employees')->cascadeOnDelete();
            $t->foreignUuid('leave_type_id')->constrained('hr_leave_types')->restrictOnDelete();
            $t->date('starts_on');
            $t->date('ends_on');
            $t->decimal('days', 5, 1);
            $t->text('reason')->nullable();
            $t->string('status', 32)->default('pending');
            $t->uuid('decided_by')->nullable();     // id d'un employé (même module)
            $t->timestampTz('decided_at')->nullable();
            $t->text('decision_note')->nullable();
            $t->timestampsTz();
            $t->uuid('created_by')->nullable();
            $t->uuid('updated_by')->nullable();

            $t->index(['organization_id', 'status']);
            $t->index(['employee_id', 'starts_on', 'ends_on']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE hr_leave_requests ADD CONSTRAINT hr_leave_requests_status_chk CHECK (status IN ('pending','approved','rejected','cancelled'))");
            DB::statement('ALTER TABLE hr_leave_requests ADD CONSTRAINT hr_leave_requests_period_chk CHECK (ends_on >= starts_on AND days > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_leave_requests');
    }
};
