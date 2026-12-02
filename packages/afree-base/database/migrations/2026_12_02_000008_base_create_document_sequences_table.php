<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_document_sequences', function (Blueprint $table): void {
            $table->uuid('organization_id');
            $table->string('sequence_key', 64);
            $table->string('period', 8);
            $table->unsignedBigInteger('last_number');
            $table->timestampTz('updated_at');

            $table->primary(['organization_id', 'sequence_key', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_document_sequences');
    }
};
