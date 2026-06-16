<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\Repository;

/**
 * Request-level idempotency backed by the cache store (Redis in production).
 * Maps an Idempotency-Key to the batch id it originally produced so a replayed
 * request returns the same batch instead of dispatching duplicate messages.
 */
class IdempotencyStore
{
    public function __construct(private readonly Repository $cache)
    {
    }

    public function existingBatchId(string $key): ?string
    {
        return $this->cache->get($this->key($key));
    }

    public function remember(string $key, string $batchId): void
    {
        $this->cache->put($this->key($key), $batchId, (int) config('notifications.idempotency_ttl'));
    }

    /**
     * Serialises concurrent requests carrying the same key so the
     * check-then-create sequence cannot race.
     */
    public function lock(string $key): Lock
    {
        return $this->cache->lock('idempotency:lock:'.$key, 15);
    }

    private function key(string $key): string
    {
        return 'idempotency:'.$key;
    }
}
