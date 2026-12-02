<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_inbox', function (Blueprint $table): void {
            $table->string('consumer', 128);
            $table->string('message_id', 64);
            $table->timestampTz('processed_at')->index();

            $table->primary(['consumer', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_inbox');
    }
};
