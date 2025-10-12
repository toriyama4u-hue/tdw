<?php

namespace App\Services;

use App\Models\Consumer;
use App\Models\Bill;

class PortalSyncService
{
    /**
     * Sync specific bills for a consumer to the consumer portal.
     * This is a best-effort operation and should not cause payment failures.
     *
     * @param Consumer $consumer
     * @param array $billIds
     * @return void
     */
    public function syncBillsToPortal(Consumer $consumer, array $billIds = []): void
    {
        try {
            // Try to find the portal consumer
            $portalConsumer = \App\ConsumerPortal\Models\Consumer::where('account_number', $consumer->account_number)->first();
            if (!$portalConsumer) return;

            if (empty($billIds)) return;

            $updatedBills = Bill::where('consumer_id', $consumer->id)
                ->whereIn('id', $billIds)
                ->get();

            foreach ($updatedBills as $adminBill) {
                try {
                    $portalBill = \App\ConsumerPortal\Models\Bill::where('consumer_id', $portalConsumer->id)
                        ->where('billing_month', $adminBill->billing_month)
                        ->first();

                    if (!$portalBill) continue;

                    // Recalculate portal bill amount_paid from portal payments if available
                    // Note: consumer portal payments may use the 'amount' column; sum that to be safe
                    if (\Illuminate\Support\Facades\Schema::connection('consumer')->hasColumn('payments', 'amount')) {
                        $totalPaid = $portalBill->payments()->sum('amount');
                    } else {
                        // fallback if portal uses amount_paid
                        $totalPaid = $portalBill->payments()->sum('amount_paid');
                    }
                    $portalBill->amount_paid = $totalPaid;

                    if ($totalPaid == 0) {
                        $portalBill->status = 'unpaid';
                    } elseif ($totalPaid >= $adminBill->amount) {
                        $portalBill->status = 'paid';
                    } else {
                        $portalBill->status = 'partial';
                    }

                    $portalBill->save();
                } catch (\Throwable $e) {
                    // continue on error
                    \Illuminate\Support\Facades\Log::warning('Portal sync bill failed', [
                        'admin_bill_id' => $adminBill->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Portal sync failed', [
                'consumer_id' => $consumer->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
