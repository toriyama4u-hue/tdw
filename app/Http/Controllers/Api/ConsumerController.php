<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consumer;
use Illuminate\Http\JsonResponse;

class ConsumerController extends Controller
{
    /**
     * GET /api/consumers/sync
     * Returns all consumers for mobile app synchronization.
     * Used to sync consumer data to mobile devices.
     */
    public function sync(): JsonResponse
    {
        $consumers = Consumer::query()
            ->whereNotNull('account_number')
            ->whereNotNull('current_tag_number')
            ->select([
                'id',
                'name',
                'account_number',
                'current_tag_number',
                'address',
                'barangay_id',
                'created_at',
                'updated_at'
            ])
            ->orderBy('name')
            ->get();

        return response()->json([
            'ok' => true,
            'data' => $consumers,
            'count' => $consumers->count(),
            'timestamp' => now()->toISOString()
        ]);
    }
}
