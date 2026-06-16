<?php

namespace App\Gateways;

use App\Enums\Channel;

class MockSmsGateway extends MockGateway
{
    public function channel(): Channel
    {
        return Channel::Sms;
    }

    protected function idPrefix(): string
    {
        return 'sms';
    }

    protected function isValidRecipient(string $recipient): bool
    {
        // E.164-ish: optional leading +, 8–15 digits.
        return (bool) preg_match('/^\+?[1-9]\d{7,14}$/', $recipient);
    }
}
