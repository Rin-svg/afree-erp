<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afreepartners_address', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->uuid('partner_id');
            $table->string('type', 16); // billing | delivery (see Domain\AddressType)
            $table->string('line1', 255);
            $table->string('line2', 255)->nullable();
            $table->string('city', 100);
            $table->string('postal_code', 20)->nullable();
            $table->char('country', 2); // ISO 3166-1 alpha-2, e.g. CM
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();

            $table->foreign('partner_id')->references('id')->on('afreepartners_partner')->cascadeOnDelete();
            $table->index(['organization_id', 'partner_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afreepartners_address');
    }
};
