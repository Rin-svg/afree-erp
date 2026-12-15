<?php

declare(strict_types=1);

namespace Afree\Hr\Tests\Unit;

use Afree\Hr\Contracts\Dto\EmployeeSummary;
use Afree\Hr\Testing\InMemoryEmployeeQuery;
use PHPUnit\Framework\TestCase;

final class InMemoryEmployeeQueryTest extends TestCase
{
    public function test_fake_finds_employee_by_id_and_user(): void
    {
        $fake = new InMemoryEmployeeQuery();
        $fake->add(new EmployeeSummary('e1', 'EMP-2026-0001', 'Awa Ndiaye', 'awa@demo.test', null, null, 'u1', 'active'));

        $this->assertTrue($fake->exists('e1'));
        $this->assertSame('e1', $fake->findByUserId('u1')?->id);
        $this->assertNull($fake->findById('missing'));
    }
}
