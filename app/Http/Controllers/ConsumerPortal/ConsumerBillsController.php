<?php

namespace App\Http\Controllers\ConsumerPortal;

use App\ConsumerPortal\Models\Bill;
use Illuminate\Http\Request;

class ConsumerBillsController extends ConsumerBaseController
{
    public function index(Request $request)
    {
        $consumer = $this->me();

        // Trigger on-demand sync to ensure bills are fresh when landing directly on this page
        try { $before = Bill::query()->where('consumer_id', $consumer->id)->count(); } catch (\Throwable $e) { $before = null; }
        $this->ensurePortalDataSynced($consumer);
        try {
            $after = Bill::query()->where('consumer_id', $consumer->id)->count();
            \Illuminate\Support\Facades\Log::info('[ConsumerBillsController] Synced consumer bills', [
                'consumer_id' => (int) $consumer->id,
                'before' => $before,
                'after' => $after,
            ]);
        } catch (\Throwable $e) {}

        // Sanitize and validate filters
        $validated = $request->validate([
            'status' => ['nullable', 'in:unpaid,partial,paid'],
            'month'  => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $query = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->orderByDesc('billing_month');

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['month'])) {
            // Expected format: YYYY-MM
            $query->whereRaw('DATE_FORMAT(billing_month, "%Y-%m") = ?', [$validated['month']]);
        }

        $bills = $query->paginate(config('pagination.per_page', 10))->withQueryString();

        $outstanding = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as outstanding')
            ->value('outstanding') ?? 0.0;

        $unpaidCount = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->count();

        return view('consumer.bills.index', compact('consumer', 'bills', 'outstanding', 'unpaidCount'));
    }
}