<?php

namespace App\Gateways;

use App\Enums\Channel;

class MockEmailGateway extends MockGateway
{
    public function channel(): Channel
    {
        return Channel::Email;
    }

    protected function idPrefix(): string
    {
        return 'email';
    }

    protected function isValidRecipient(string $recipient): bool
    {
        return filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false;
    }
}
