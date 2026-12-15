<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_leave_balances', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->foreignUuid('employee_id')->constrained('hr_employees')->cascadeOnDelete();
            $t->foreignUuid('leave_type_id')->constrained('hr_leave_types')->restrictOnDelete();
            $t->smallInteger('year');
            $t->decimal('allocated', 5, 1)->default(0);
            $t->decimal('used', 5, 1)->default(0);
            $t->timestampsTz();
            $t->uuid('created_by')->nullable();
            $t->uuid('updated_by')->nullable();

            $t->unique(['employee_id', 'leave_type_id', 'year']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE hr_leave_balances ADD CONSTRAINT hr_leave_balances_chk CHECK (allocated >= 0 AND used >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_leave_balances');
    }
};
