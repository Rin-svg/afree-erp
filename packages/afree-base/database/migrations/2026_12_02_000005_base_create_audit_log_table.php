<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit log. Besides the application never updating it, the
 * database itself rejects UPDATE and DELETE so a compromised code path cannot
 * rewrite history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_audit_log', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->nullable()->index();
            $table->uuid('actor_id')->nullable()->index();
            $table->string('action', 128)->index();
            $table->string('subject_type', 128)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->json('changes')->nullable();
            $table->json('metadata')->nullable();
            $table->string('correlation_id', 128)->nullable()->index();
            $table->timestampTz('occurred_at')->index();

            $table->index(['subject_type', 'subject_id']);
        });

        match (DB::getDriverName()) {
            'pgsql' => $this->protectOnPostgres(),
            'sqlite' => $this->protectOnSqlite(),
            default => null,
        };
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS base_audit_log_append_only ON base_audit_log');
            DB::unprepared('DROP FUNCTION IF EXISTS base_audit_log_reject_change()');
        }

        Schema::dropIfExists('base_audit_log');
    }

    private function protectOnPostgres(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION base_audit_log_reject_change() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'base_audit_log is append-only (% refused)', TG_OP;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER base_audit_log_append_only
                BEFORE UPDATE OR DELETE ON base_audit_log
                FOR EACH ROW EXECUTE FUNCTION base_audit_log_reject_change();
            SQL);
    }

    private function protectOnSqlite(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER base_audit_log_no_update BEFORE UPDATE ON base_audit_log
            BEGIN SELECT RAISE(ABORT, 'base_audit_log is append-only (UPDATE refused)'); END;
            SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER base_audit_log_no_delete BEFORE DELETE ON base_audit_log
            BEGIN SELECT RAISE(ABORT, 'base_audit_log is append-only (DELETE refused)'); END;
            SQL);
    }
};
