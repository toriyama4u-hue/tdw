<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Consumer;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;

class PaymentsController extends Controller
{
    private function authorizeManage(): void
    {
        Gate::authorize('manage-consumers');
    }

    public function selectConsumer(Request $request)
    {
        $this->authorizeManage();

        $q = trim((string) $request->query('q', ''));
        $consumers = Consumer::query()
            ->select('consumers.*')
            ->whereNotNull('account_number')
            ->whereNotNull('current_tag_number')
            ->when($q !== '', function ($query) use ($q) {
                $qNorm = $this->normalizeTag($q);
                $query->leftJoin('water_meters', 'water_meters.consumer_id', '=', 'consumers.id')
                    ->where(function ($w) use ($q, $qNorm) {
                        $w->where('consumers.name', 'like', "%{$q}%")
                          ->orWhere('consumers.account_number', 'like', "%{$q}%")
                          ->orWhereRaw("REPLACE(REPLACE(UPPER(consumers.current_tag_number), '-', ''), ' ', '') LIKE ?", ["%{$qNorm}%"])
                          ->orWhereRaw("REPLACE(REPLACE(UPPER(water_meters.tag_number), '-', ''), ' ', '') LIKE ?", ["%{$qNorm}%"]);
                    })
                    ->distinct();
            })
            ->orderBy('consumers.name')
            ->paginate(config('pagination.per_page', 10))
            ->withQueryString();

        // Check which consumers have unpaid bills
        $hasUnpaidBills = [];
        foreach ($consumers as $consumer) {
            $hasUnpaidBills[$consumer->id] = Bill::where('consumer_id', $consumer->id)
                ->whereIn('status', ['unpaid', 'partial'])
                ->exists();
        }

        return view('admin.payments.select_consumer', compact('consumers', 'q', 'hasUnpaidBills'));
    }

    public function create(Request $request)
    {
        $this->authorizeManage();

        $consumerId = (int) $request->query('consumer', 0);
        if ($consumerId <= 0) {
            return redirect()->route('admin.payments.select_consumer')->with('warning', 'Select a consumer to process payment.');
        }

        $consumer = Consumer::with(['waterMeters' => function ($q) {
            $q->whereNotNull('tag_number')
              ->orderByDesc('installed_at')
              ->orderByDesc('id');
        }])->find($consumerId);

        if (!$consumer) {
            return redirect()->route('admin.payments.select_consumer')->with('error', 'Consumer not found.');
        }

        if (empty($consumer->account_number) || empty($consumer->current_tag_number)) {
            return redirect()->route('admin.payments.select_consumer')->with('error', 'This consumer has no issued identifiers yet.');
        }

        // Get all unpaid/partial bills for this consumer
        $unpaidBills = Bill::with('waterMeter')->with('consumer')
            ->where('consumer_id', $consumer->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('billing_month')
            ->get();

        // Derive arrears for display if not stored on the bill (mirrors Bills page logic)
        foreach ($unpaidBills as $b) {
            if (!isset($b->arrears)) {
                $prior = Bill::where('consumer_id', $consumer->id)
                    ->whereDate('billing_month', '<', optional($b->billing_month)->toDateString())
                    ->whereIn('status', ['unpaid','partial'])
                    ->get(['total_due','amount','amount_paid']);
                $derived = (float) $prior->sum(function ($pb) {
                    $base = (float) (($pb->total_due ?? $pb->amount) ?? 0);
                    $paid = (float) ($pb->amount_paid ?? 0);
                    return max($base - $paid, 0);
                });
                $b->derived_arrears = $derived;
            } else {
                $b->derived_arrears = (float) $b->arrears;
            }
            // Also expose a normalized total due for display (before penalty)
            $b->display_total = (float) (($b->total_due ?? $b->amount) ?? 0);
        }

        if ($unpaidBills->isEmpty()) {
            return redirect()->route('admin.payments.select_consumer')->with('warning', 'This consumer has no unpaid bills.');
        }

        // Calculate current arrears (sum of (total_due or amount) - amount_paid for unpaid/partial)
        $arrearsRows = Bill::where('consumer_id', $consumer->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->get(['total_due','amount','amount_paid']);
        $currentArrears = (float) $arrearsRows->sum(function ($b) {
            $base = (float) (($b->total_due ?? $b->amount) ?? 0);
            $paid = (float) ($b->amount_paid ?? 0);
            return max($base - $paid, 0);
        });

        $billing = config('billing');

        return view('admin.payments.create', [
            'consumer' => $consumer,
            'unpaidBills' => $unpaidBills,
            'currentArrears' => $currentArrears,
            'billing' => $billing,
        ]);
    }

    public function store(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('=== PAYMENT FORM SUBMITTED ===', [
            'all_input' => $request->all(),
            'user_id' => auth()->id(),
        ]);

        $this->authorizeManage();

        $consumer = null;
        $bills = null;
        $paymentAmount = null;
        $paymentType = null;

        try {
            $validated = $request->validate([
                'consumer_id' => ['required', 'integer', 'exists:consumers,id'],
                'selected_bills' => ['nullable', 'array'],
                'selected_bills.*' => ['integer', 'exists:bills,id'],
                'payment_type' => ['required', 'in:full,partial'],
                'payment_amount' => ['required_if:payment_type,partial', 'numeric', 'min:0.01'],
                'payment_method' => ['required', 'string', 'max:255'],
                'payment_date' => ['required', 'date'],
            ]);

            \Illuminate\Support\Facades\Log::info('=== VALIDATION PASSED ===', [
                'validated_data' => $validated,
            ]);

            $consumer = Consumer::findOrFail((int) $validated['consumer_id']);
            $paymentType = $validated['payment_type'];
            $paymentAmount = (float) ($validated['payment_amount'] ?? 0);

            // Resolve target bills: prefer explicit selection; fallback to all unpaid/partial
            $selectedIds = (array) ($validated['selected_bills'] ?? []);
            if (!empty($selectedIds)) {
                $bills = Bill::with('consumer')
                    ->where('consumer_id', $consumer->id)
                    ->whereIn('id', $selectedIds)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->get();
                if ($bills->count() !== count($selectedIds)) {
                    $msg = 'Some selected bills are not valid or already paid.';
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 422);
                    }
                    return back()->withErrors(['selected_bills' => $msg])->withInput();
                }
            } else {
                $bills = Bill::with('consumer')
                    ->where('consumer_id', $consumer->id)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->get();
                if ($bills->isEmpty()) {
                    $msg = 'No unpaid or partial bills available for this consumer.';
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 422);
                    }
                    return back()->withErrors(['selected_bills' => $msg])->withInput();
                }
            }

            $paymentDate = Carbon::parse($validated['payment_date']);
            $paymentMethod = $validated['payment_method'];

            // Calculate totals and penalties (base + penalty)
            $totals = $this->calculatePaymentTotals($bills, $paymentDate);

            if ($paymentType === 'full') {
                $paymentAmount = $totals['final_total'];
            } else {
                if ($paymentAmount > $totals['final_total']) {
                    $msg = 'Payment amount cannot exceed the total due.';
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 422);
                    }
                    return back()->withErrors(['payment_amount' => $msg])->withInput();
                }
            }

            // Optional client-provided partial distribution
            $billsDistribution = null;
            if ($request->filled('bills_distribution')) {
                try {
                    $decoded = json_decode((string) $request->input('bills_distribution'), true);
                    if (is_array($decoded)) { $billsDistribution = $decoded; }
                } catch (\Throwable $e) {}
            }

            // Process
            $this->processPayment($consumer, $bills, $paymentAmount, $paymentMethod, $paymentDate, $paymentType, $billsDistribution);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment processed successfully',
                    'redirect' => route('records.bills'),
                ]);
            }

            return redirect()->route('admin.payments.select_consumer')
                ->with('bannerText', "✅ Payment of ₱" . number_format($paymentAmount, 2) . " processed successfully for {$consumer->name}!")
                ->with('bannerClass', 'alert-success');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('=== PAYMENT PROCESSING FAILED ===', [
                'consumer_id' => $consumer?->id ?? null,
                'payment_amount' => $paymentAmount ?? null,
                'payment_type' => $paymentType ?? null,
                'bills_count' => $bills?->count() ?? 0,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment processing failed: ' . $e->getMessage(),
                ], 422);
            }
            return back()->withErrors(['payment' => 'Payment processing failed: ' . $e->getMessage()])->withInput();
        }
    }

    private function calculatePaymentTotals($bills, $paymentDate)
    {
        $subtotal = 0.0;   // base (total_due or derived)
        $penalty  = 0.0;   // penalty (based on bill->amount)

        foreach ($bills as $bill) {
            $base = (float) ($bill->total_due ?? ($bill->amount ?? 0));
            $subtotal += max($base, 0);

            if ($paymentDate->isAfter($bill->due_date)) {
                $rate = (float) data_get(config('billing'), "penalties.{$bill->consumer->type}", data_get(config('billing'), 'penalties.residential', 0));
                $p = (float) $base * $rate;
                $penalty += max($p, 0);
            }
        }

        return [
            'subtotal'    => $subtotal,
            'penalty'     => $penalty,
            'final_total' => $subtotal + $penalty,
        ];
    }

    private function processPayment($consumer, $bills, $paymentAmount, $paymentMethod, $paymentDate, $paymentType, $billsDistribution = null)
    {
        // Build distribution map if partial with breakdown
        $distMap = [];
        $distTotal = 0.0;
        if ($paymentType === 'partial' && is_array($billsDistribution) && !empty($billsDistribution)) {
            foreach ($billsDistribution as $row) {
                $id = (int) data_get($row, 'id');
                $td = (float) data_get($row, 'totalDue', 0);
                $pn = (float) data_get($row, 'penalty', 0);
                $distMap[$id] = ['totalDue' => $td, 'penalty' => $pn];
                $distTotal += ($td + $pn);
            }
        }

        DB::transaction(function () use ($consumer, $bills, $paymentAmount, $paymentMethod, $paymentDate, $paymentType, $distMap, $distTotal) {
            $remaining = (float) $paymentAmount;

            $bills = $bills->sortBy('billing_month');

            foreach ($bills as $idx => $bill) {
                if ($remaining <= 0) { break; }

                // Base due (prefer total_due)
                $base = (float) ($bill->total_due ?? ($bill->amount ?? 0));
                $alreadyPaid = (float) ($bill->amount_paid ?? 0);

                // Penalty if overdue (on bill->amount)
                $rate = $paymentDate->isAfter($bill->due_date)
                    ? (float) data_get(config('billing'), "penalties.{$bill->consumer->type}", data_get(config('billing'), 'penalties.residential', 0))
                    : 0.0;
                $penalty = (float) $base * $rate;

                $outstanding = max(($base + $penalty) - $alreadyPaid, 0);
                if ($outstanding <= 0) { continue; }

                // Default payable
                $payable = min($remaining, $outstanding);

                // Proportional share for partial payments if breakdown is present
                if ($paymentType === 'partial' && !empty($distMap)) {
                    $dist = $distMap[$bill->id] ?? null;
                    if ($dist && $distTotal > 0) {
                        $billDesired = ((float) $dist['totalDue'] + (float) $dist['penalty']) * ($paymentAmount / $distTotal);
                        $payable = min($remaining, min($billDesired, $outstanding));
                    }
                }

                if ($payable <= 0) { continue; }

                // Create payment record
                $payment = Payment::create([
                    'bill_id' => $bill->id,
                    'amount' => $payable,
                    'status' => 'completed',
                    'method' => $paymentMethod,
                    'paid_at' => $paymentDate,
                ]);

                // Update bill
                $newPaid = $alreadyPaid + $payable;
                $newOutstanding = max(($base + $penalty) - $newPaid, 0);
                $newStatus = $newOutstanding <= 0.00001 ? 'paid' : 'partial';

                DB::table('bills')->where('id', $bill->id)->update([
                    'amount_paid' => $newPaid,
                    'status' => $newStatus,
                ]);

                $remaining -= $payable;
            }
        });

        // Verification logs and portal sync
        $this->verifyPaymentProcessing($consumer, $bills);
        $this->syncPaymentToConsumerPortal($consumer);
    }

    private function verifyPaymentProcessing($consumer, $bills)
    {
        foreach ($bills as $bill) {
            $updatedBill = Bill::find($bill->id);
            \Illuminate\Support\Facades\Log::info('Payment verification', [
                'bill_id' => $bill->id,
                'original_amount_paid' => $bill->amount_paid,
                'updated_amount_paid' => $updatedBill->amount_paid,
                'original_status' => $bill->status,
                'updated_status' => $updatedBill->status,
            ]);
        }
    }

    private function syncPaymentToConsumerPortal($consumer)
    {
        try {
            $portalConsumer = \App\ConsumerPortal\Models\Consumer::where('account_number', $consumer->account_number)->first();
            if (!$portalConsumer) { return; }

            $updatedBills = Bill::where('consumer_id', $consumer->id)
                ->whereIn('status', ['paid', 'partial'])
                ->get();

            foreach ($updatedBills as $adminBill) {
                $portalBill = \App\ConsumerPortal\Models\Bill::where('consumer_id', $portalConsumer->id)
                    ->where('billing_month', $adminBill->billing_month)
                    ->first();

                if ($portalBill) {
                    $portalBill->update([
                        'amount_paid' => $adminBill->amount_paid,
                        'status' => $adminBill->status,
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to sync payment to consumer portal', [
                'consumer_id' => $consumer->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function normalizeTag(string $s): string
    {
        return strtoupper(str_replace([' ', '-'], '', $s));
    }
}
