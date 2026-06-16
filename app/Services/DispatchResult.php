<?php

namespace App\Services;

use App\Models\Batch;

final class DispatchResult
{
    public function __construct(
        public readonly Batch $batch,
        /** True when an identical (idempotent) request was replayed — no new messages dispatched. */
        public readonly bool $replayed,
    ) {
    }
}
