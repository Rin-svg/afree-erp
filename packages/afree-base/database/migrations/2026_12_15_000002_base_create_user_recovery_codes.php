<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_user_recovery_codes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->string('code_hash', 255);
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at');

            $table->index(['user_id', 'used_at']);
            $table->foreign('user_id')->references('id')->on('base_users')->cascadeOnDelete();
        });

        Schema::table('base_users', function (Blueprint $table): void {
            $table->text('mfa_secret')->nullable();
            $table->timestampTz('mfa_enabled_at')->nullable();
            $table->unsignedBigInteger('mfa_last_counter')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('base_users', function (Blueprint $table): void {
            $table->dropColumn(['mfa_secret', 'mfa_enabled_at', 'mfa_last_counter']);
        });
        Schema::dropIfExists('base_user_recovery_codes');
    }
};
