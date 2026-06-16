<?php

namespace App\Enums;

enum NotificationStatus: string
{
    /** Accepted and waiting to be sent. */
    case Queued = 'queued';

    /** Handed off to the gateway/provider. */
    case Sent = 'sent';

    /** Confirmed delivered by the provider. */
    case Delivered = 'delivered';

    /** Delivery failed (invalid recipient, provider rejection, retries exhausted). */
    case Rejected = 'rejected';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Rejected], true);
    }

    /**
     * Guards the lifecycle so a late/duplicate event cannot move a notification
     * backwards (e.g. a delivered message can never become "sent" again).
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Queued => in_array($next, [self::Sent, self::Delivered, self::Rejected], true),
            self::Sent => in_array($next, [self::Delivered, self::Rejected], true),
            self::Delivered, self::Rejected => false,
        };
    }
}
