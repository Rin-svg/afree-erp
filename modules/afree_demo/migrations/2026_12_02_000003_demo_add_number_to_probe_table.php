<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_probe', function (Blueprint $table): void {
            $table->string('number', 32)->nullable()->after('organization_id');
            $table->unique(['organization_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::table('demo_probe', function (Blueprint $table): void {
            $table->dropUnique(['organization_id', 'number']);
            $table->dropColumn('number');
        });
    }
};
