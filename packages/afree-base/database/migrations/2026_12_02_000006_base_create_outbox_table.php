<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_outbox', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('event_name', 128);
            $table->unsignedSmallInteger('event_version');
            $table->uuid('organization_id')->nullable();
            $table->string('correlation_id', 128)->nullable();
            $table->json('payload');
            $table->string('status', 16);
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampTz('available_at');
            $table->timestampTz('published_at')->nullable();

            $table->index(['status', 'available_at']);
            $table->index(['event_name', 'event_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_outbox');
    }
};
