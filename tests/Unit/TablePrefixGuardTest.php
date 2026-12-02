<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Modules\TablePrefixGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TablePrefixGuardTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function statements(): iterable
    {
        yield 'create table' => ['create table "demo_probe" ("id" uuid not null)', ['demo_probe']];
        yield 'create if not exists' => ['CREATE TABLE IF NOT EXISTS `demo_x` (id int)', ['demo_x']];
        yield 'schema qualified' => ['alter table "public"."base_users" add column "x" int', ['base_users']];
        yield 'foreign key' => [
            'alter table "demo_probe" add constraint "fk" foreign key ("organization_id") references "base_organizations" ("id")',
            ['demo_probe', 'base_organizations'],
        ];
        yield 'drop several' => ['drop table if exists "demo_a", "sales_b" cascade', ['demo_a', 'sales_b']];
        yield 'index' => ['create unique index "demo_probe_x_unique" on "demo_probe" ("x")', ['demo_probe']];
        yield 'insert' => ['insert into "base_permissions" ("code") values (?)', ['base_permissions']];
        yield 'update' => ['update "base_users" set "is_active" = ?', ['base_users']];
        yield 'delete' => ['delete from "sales_orders"', ['sales_orders']];
        yield 'truncate' => ['truncate table "base_audit_log"', ['base_audit_log']];
        yield 'sqlite rename' => ['alter table "__temp__demo_probe" rename to "demo_probe"', ['__temp__demo_probe', 'demo_probe']];
        yield 'on delete cascade is not a delete' => [
            'alter table "demo_a" add constraint "f" foreign key ("b") references "demo_b" ("id") on delete cascade on update cascade',
            ['demo_a', 'demo_b'],
        ];
        yield 'select' => ['select * from "base_users"', []];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('statements')]
    public function test_tables_touched_by_a_statement_are_detected(string $sql, array $expected): void
    {
        $tables = TablePrefixGuard::tablesIn($sql);
        sort($tables);
        sort($expected);

        $this->assertSame($expected, $tables);
    }
}
