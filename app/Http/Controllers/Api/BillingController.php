<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use Illuminate\Http\JsonResponse;

class BillingController extends Controller
{
    /**
     * GET /api/billing/sync
     * Returns recent bills for mobile app synchronization.
     * Used to sync billing data to mobile devices for offline access.
     */
    public function sync(): JsonResponse
    {
        $bills = Bill::query()
            ->select([
                'id',
                'consumer_id',
                'water_meter_id',
                'billing_month',
                'amount',
                'amount_paid',
                'status',
                'due_date',
                'created_at',
                'updated_at'
            ])
            ->whereIn('status', ['unpaid', 'partial'])
            ->latest('billing_month')
            ->limit(1000)
            ->get();

        return response()->json([
            'ok' => true,
            'data' => $bills,
            'count' => $bills->count(),
            'timestamp' => now()->toISOString()
        ]);
    }
}
