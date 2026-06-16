<?php

namespace Tests\Unit;

use App\Enums\NotificationStatus;
use PHPUnit\Framework\TestCase;

class NotificationStatusTest extends TestCase
{
    public function test_terminal_states(): void
    {
        $this->assertTrue(NotificationStatus::Delivered->isTerminal());
        $this->assertTrue(NotificationStatus::Rejected->isTerminal());
        $this->assertFalse(NotificationStatus::Queued->isTerminal());
        $this->assertFalse(NotificationStatus::Sent->isTerminal());
    }

    public function test_only_legal_transitions_are_allowed(): void
    {
        $this->assertTrue(NotificationStatus::Queued->canTransitionTo(NotificationStatus::Sent));
        $this->assertTrue(NotificationStatus::Queued->canTransitionTo(NotificationStatus::Rejected));
        $this->assertTrue(NotificationStatus::Sent->canTransitionTo(NotificationStatus::Delivered));
        $this->assertTrue(NotificationStatus::Sent->canTransitionTo(NotificationStatus::Rejected));

        // Cannot move backwards or out of a terminal state.
        $this->assertFalse(NotificationStatus::Sent->canTransitionTo(NotificationStatus::Queued));
        $this->assertFalse(NotificationStatus::Delivered->canTransitionTo(NotificationStatus::Sent));
        $this->assertFalse(NotificationStatus::Rejected->canTransitionTo(NotificationStatus::Delivered));
    }
}
