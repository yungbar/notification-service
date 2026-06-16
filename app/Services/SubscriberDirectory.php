<?php

namespace App\Services;

use App\Enums\Channel;
use Illuminate\Support\Str;

/**
 * Stub subscriber directory. In a real platform this would call a subscriber /
 * profile service to resolve a subscriber id into a concrete phone / email.
 *
 * Deterministic conventions make the lifecycle easy to demo and test:
 *   - id starting with "unknown"/"missing" -> no contact (rejected: unknown subscriber)
 *   - id starting with "invalid"           -> malformed address (rejected by gateway)
 *   - anything else                        -> a derived, valid address
 */
class SubscriberDirectory
{
    public function resolve(string $subscriberId, Channel $channel): ?string
    {
        $id = strtolower(trim($subscriberId));

        if ($id === '' || Str::startsWith($id, ['unknown', 'missing'])) {
            return null;
        }

        if (Str::startsWith($id, 'invalid')) {
            return $channel === Channel::Sms ? '12' : 'not-an-email';
        }

        return match ($channel) {
            Channel::Sms => '+1555'.str_pad((string) (crc32($subscriberId) % 10_000_000), 7, '0', STR_PAD_LEFT),
            Channel::Email => preg_replace('/[^a-z0-9]+/', '.', $id).'@example.test',
        };
    }
}
