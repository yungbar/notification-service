<?php

namespace App\Enums;

enum Channel: string
{
    case Sms = 'sms';
    case Email = 'email';

    /**
     * Rate-limit key (messages per second) defined in config/notifications.php.
     */
    public function rateLimit(): int
    {
        return (int) config("notifications.rate_limits.{$this->value}", 0);
    }
}
