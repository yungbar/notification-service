<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use Illuminate\Http\JsonResponse;

class BatchController extends Controller
{
    /**
     * Aggregate status of a broadcast (counts per delivery status).
     */
    public function __invoke(Batch $batch): JsonResponse
    {
        $counts = $batch->notifications()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'batch_id' => $batch->id,
            'channel' => $batch->channel->value,
            'priority' => $batch->priority->value,
            'message' => $batch->message,
            'total_recipients' => $batch->total_recipients,
            'status_counts' => [
                'queued' => (int) ($counts['queued'] ?? 0),
                'sent' => (int) ($counts['sent'] ?? 0),
                'delivered' => (int) ($counts['delivered'] ?? 0),
                'rejected' => (int) ($counts['rejected'] ?? 0),
            ],
            'created_at' => $batch->created_at?->toIso8601String(),
        ]);
    }
}
