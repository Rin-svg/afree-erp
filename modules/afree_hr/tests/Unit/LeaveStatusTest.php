<?php

declare(strict_types=1);

namespace Afree\Hr\Tests\Unit;

use Afree\Hr\Domain\Enums\LeaveStatus;
use PHPUnit\Framework\TestCase;

final class LeaveStatusTest extends TestCase
{
    public function test_pending_can_be_approved_rejected_or_cancelled(): void
    {
        $this->assertTrue(LeaveStatus::Pending->canTransitionTo(LeaveStatus::Approved));
        $this->assertTrue(LeaveStatus::Pending->canTransitionTo(LeaveStatus::Rejected));
        $this->assertTrue(LeaveStatus::Pending->canTransitionTo(LeaveStatus::Cancelled));
    }

    public function test_approved_can_only_be_cancelled(): void
    {
        $this->assertTrue(LeaveStatus::Approved->canTransitionTo(LeaveStatus::Cancelled));
        $this->assertFalse(LeaveStatus::Approved->canTransitionTo(LeaveStatus::Rejected));
        $this->assertFalse(LeaveStatus::Approved->canTransitionTo(LeaveStatus::Pending));
    }

    public function test_final_states_cannot_change(): void
    {
        foreach ([LeaveStatus::Rejected, LeaveStatus::Cancelled] as $final) {
            foreach (LeaveStatus::cases() as $target) {
                $this->assertFalse($final->canTransitionTo($target));
            }
        }
    }
}
