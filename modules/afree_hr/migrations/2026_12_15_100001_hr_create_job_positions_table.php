<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_job_positions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->string('title', 150);
            $t->uuid('department_id')->nullable(); // référence logique : afree_org
            $t->boolean('is_active')->default(true);
            $t->timestampsTz();
            $t->uuid('created_by')->nullable();
            $t->uuid('updated_by')->nullable();
            $t->softDeletesTz();
            $t->unique(['organization_id', 'title']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_job_positions');
    }
};
