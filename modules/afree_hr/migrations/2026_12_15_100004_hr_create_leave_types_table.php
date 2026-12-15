<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_leave_types', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->string('code', 32);
            $t->string('name', 120);
            $t->decimal('days_per_year', 5, 1)->default(0); // 0 = non décompté d'un solde
            $t->boolean('is_paid')->default(true);
            $t->boolean('requires_approval')->default(true);
            $t->timestampsTz();
            $t->uuid('created_by')->nullable();
            $t->uuid('updated_by')->nullable();
            $t->softDeletesTz();

            $t->unique(['organization_id', 'code']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE hr_leave_types ADD CONSTRAINT hr_leave_types_days_chk CHECK (days_per_year >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_leave_types');
    }
};
