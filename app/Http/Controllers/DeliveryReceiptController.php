<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeliveryReceiptRequest;
use App\Services\DeliveryReceiptService;
use Illuminate\Http\JsonResponse;

class DeliveryReceiptController extends Controller
{
    /**
     * Inbound provider delivery receipt (DLR) webhook. Idempotent: replaying a
     * receipt, or one that arrives after a terminal status, is a safe no-op.
     */
    public function __invoke(DeliveryReceiptRequest $request, DeliveryReceiptService $receipts): JsonResponse
    {
        $applied = $receipts->apply(
            $request->validated('provider_message_id'),
            $request->status(),
            $request->validated('detail'),
        );

        return response()->json([
            'applied' => $applied,
        ]);
    }
}
