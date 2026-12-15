<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_employees', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->string('reference', 32);
            $t->uuid('user_id')->nullable();        // référence logique : base_users
            $t->uuid('department_id')->nullable();  // référence logique : afree_org
            $t->uuid('manager_id')->nullable()->index();
            $t->foreignUuid('job_position_id')->nullable()->constrained('hr_job_positions')->nullOnDelete();
            $t->string('first_name', 100);
            $t->string('last_name', 100);
            $t->string('email', 190);
            $t->string('phone', 40)->nullable();
            $t->text('national_id')->nullable();    // chiffré (cast encrypted)
            $t->date('birth_on')->nullable();
            $t->date('hired_on');
            $t->date('terminated_on')->nullable();
            $t->string('status', 32)->default('active');
            $t->timestampsTz();
            $t->uuid('created_by')->nullable();
            $t->uuid('updated_by')->nullable();
            $t->softDeletesTz();

            $t->unique(['organization_id', 'reference']);
            $t->unique(['organization_id', 'email']);
            $t->index(['organization_id', 'status']);
            $t->index(['organization_id', 'user_id']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE hr_employees ADD CONSTRAINT hr_employees_status_chk CHECK (status IN ('active','terminated'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_employees');
    }
};
