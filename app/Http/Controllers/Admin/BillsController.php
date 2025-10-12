<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Consumer;
use App\Models\WaterMeter;
use App\Models\MeterReading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

use App\ConsumerPortal\Models\Bill as PortalBill;
use App\ConsumerPortal\Models\Consumer as PortalConsumer;
use App\ConsumerPortal\Models\WaterMeter as PortalWaterMeter;
use App\ConsumerPortal\Models\PortalNotification;
use App\Services\BillingEligibility;

class BillsController extends Controller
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

        $service = app(BillingEligibility::class);
        $eligibility = [];
        $month = Carbon::now()->startOfMonth();
        foreach ($consumers as $c) {
            $eligibility[$c->id] = $service->evaluate($c, $month);
        }

        return view('bills.select_consumer', compact('consumers', 'q', 'eligibility'));
    }

    public function create(Request $request)
    {
        $this->authorizeManage();

        $consumerId = (int) $request->query('consumer', 0);
        if ($consumerId <= 0) {
            return redirect()->route('bills.select_consumer')->with('warning', 'Select a consumer to issue a bill.');
        }

        $consumer = Consumer::with(['waterMeters' => function ($q) {
            $q->whereNotNull('tag_number')
              ->orderByDesc('installed_at')
              ->orderByDesc('id');
        }])->find($consumerId);

        if (!$consumer) {
            return redirect()->route('bills.select_consumer')->with('error', 'Consumer not found.');
        }

        if (empty($consumer->account_number) || empty($consumer->current_tag_number)) {
            return redirect()->route('bills.select_consumer')->with('error', 'This consumer has no issued identifiers yet.');
        }

        $meters = $consumer->waterMeters;
        if ($meters->isEmpty()) {
            return redirect()->route('bills.select_consumer')->with('error', 'This consumer has no tagged meter. Issue a Tag Number first.');
        }

        $defaultMeterId = optional($meters->firstWhere('tag_number', $consumer->current_tag_number))->id ?? $meters->first()->id;
        $defaultBillingMonth = Carbon::now()->format('Y-m');
        $defaultDueDate = Carbon::now()->endOfMonth()->addDays(15)->toDateString();

        // Previous reading by meter (validated latest)
        $prevByMeter = [];
        foreach ($meters as $m) {
            $prevByMeter[$m->id] = (float) (MeterReading::where('water_meter_id', $m->id)
                ->where('status', 'validated')
                ->orderByDesc('reading_date')->orderByDesc('id')
                ->value('reading_value') ?? 0);
        }

        // Default arrears from prior unpaid/partial bills (avoid selecting optional columns for cross-schema safety)
        $prior = Bill::where('consumer_id', $consumer->id)
            ->whereIn('status', ['unpaid','partial'])
            ->get(['amount','amount_paid']);
        $defaultArrears = (float) $prior->sum(function ($b) {
            // total_due may exist in some schemas; if not selected, it will be null and we fallback to amount
            $base = (float) (($b->total_due ?? $b->amount) ?? 0);
            $paid = (float) ($b->amount_paid ?? 0);
            return max($base - $paid, 0);
        });

        $billing = config('billing');

        return view('bills.create', [
            'consumer' => $consumer,
            'meters' => $meters,
            'defaultMeterId' => $defaultMeterId,
            'defaultBillingMonth' => $defaultBillingMonth,
            'defaultDueDate' => $defaultDueDate,
            'prevByMeter' => $prevByMeter,
            'defaultArrears' => $defaultArrears,
            'billing' => $billing,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'consumer_id'     => ['required', 'integer', 'exists:consumers,id'],
            'water_meter_id'  => ['required', 'integer', 'exists:water_meters,id'],
            'billing_month'   => ['required', 'date_format:Y-m'],
            'arrears'         => ['nullable', 'numeric', 'min:0'],
            'others'          => ['nullable', 'numeric', 'min:0'],
            'meter_reader_date' => ['nullable', 'date'],
            'due_date'        => ['nullable', 'date'],
        ]);

        $consumer = Consumer::findOrFail((int) $validated['consumer_id']);
        $meter = WaterMeter::findOrFail((int) $validated['water_meter_id']);

        if ($meter->consumer_id !== $consumer->id) {
            return back()->withErrors(['water_meter_id' => 'Selected meter does not belong to this consumer.'])->withInput();
        }
        if (empty($meter->tag_number)) {
            return back()->withErrors(['water_meter_id' => 'Selected meter has no Tag Number.'])->withInput();
        }
        if (empty($consumer->account_number) || empty($consumer->current_tag_number)) {
            return back()->with('error', 'Consumer is missing identifiers (Account or Tag).')->withInput();
        }

        $month = Carbon::createFromFormat('Y-m', $validated['billing_month'])->startOfMonth();
        $billingMonth = $month->toDateString();

        // Uniqueness guard
        $exists = Bill::where('consumer_id', $consumer->id)
            ->whereDate('billing_month', $billingMonth)
            ->exists();
        if ($exists) {
            return back()->withErrors([
                'billing_month' => 'A bill for this consumer and month already exists.'
            ])->withInput();
        }

        $dueDate = !empty($validated['due_date'])
            ? Carbon::parse($validated['due_date'])->toDateString()
            : $month->copy()->endOfMonth()->addDays(15)->toDateString();

        $eligService = app(BillingEligibility::class);
        $elig = $eligService->evaluate($consumer, $month, (int) $meter->id);

        if (!($elig['eligible'] ?? false)) {
            $msg = implode('; ', $elig['reasons'] ?? []);
            return back()->withErrors([
                'billing_month' => $msg !== '' ? $msg : 'This consumer is not eligible to be billed for the selected month.'
            ])->withInput();
        }

        $reading = $elig['reading'];
        $previousReading = (float) ($elig['previous_value'] ?? 0.0);
        $presentReading = (float) ($reading?->reading_value ?? 0.0);

        $usage = round($presentReading - $previousReading, 3);
        
        // Validate reading: present must be higher than previous
        if ($presentReading <= $previousReading) {
            return back()->withErrors([
                'billing_month' => 'Invalid reading. Present reading must be higher than previous reading.'
            ])->withInput();
        }
        
        $ctype = (string) ($consumer->getAttribute('type') ?? '');
        $type = in_array($ctype, ['residential', 'commercial'], true) ? $ctype : 'residential';
        $rate = (float) data_get(config('billing'), "rates.$type", data_get(config('billing'), 'rates.residential', 0));
        $minCharge = (float) data_get(config('billing'), "min_charge.$type", data_get(config('billing'), 'min_charge.residential', 0));

        // Calculate bill with minimum charge logic
        // Bill Amount = max(Usage × Rate, Minimum Charge)
        $calculatedAmount = round($usage * $rate, 2);
        $billAmount = max($calculatedAmount, $minCharge);

        // Franchise tax applies to the (possibly minimum) bill amount
        $frTaxRate = (float) (config('billing.franchise_tax') ?? 0);
        $franchiseTax = round($billAmount * $frTaxRate, 2);

        $arrears = round((float) ($validated['arrears'] ?? 0), 2);
        $others = round((float) ($validated['others'] ?? 0), 2);

        $totalDue = round($billAmount + $franchiseTax + $arrears + $others, 2);

        $penaltyRate = (float) data_get(config('billing'), "penalties.$type", data_get(config('billing'), 'penalties.residential', 0));
        $afterDue = round($totalDue * (1 + $penaltyRate), 2);

        $meterReaderDate = !empty($validated['meter_reader_date'])
            ? Carbon::parse($validated['meter_reader_date'])->toDateString()
            : null;

        $bill = null;
        try {
            DB::transaction(function () use (&$bill, $consumer, $meter, $billingMonth, $dueDate, $previousReading, $presentReading, $usage, $franchiseTax, $arrears, $others, $totalDue, $afterDue, $meterReaderDate, $reading) {
                $data = [
                    'consumer_id'    => $consumer->id,
                    'water_meter_id' => $meter->id,
                    'billing_month'  => $billingMonth,
                    // keep legacy 'amount' as the primary total for all schemas
                    'amount'         => $totalDue,
                    'amount_paid'    => 0,
                    'status'         => 'unpaid',
                    'due_date'       => $dueDate,
                ];
                // Only include optional columns when they exist in the current schema (backward compatible)
                if (Schema::hasColumn('bills', 'previous_reading'))      { $data['previous_reading'] = $previousReading; }
                if (Schema::hasColumn('bills', 'present_reading'))       { $data['present_reading']  = $presentReading;  }
                if (Schema::hasColumn('bills', 'usage_m3'))              { $data['usage_m3']         = $usage;           }
                if (Schema::hasColumn('bills', 'franchise_tax'))         { $data['franchise_tax']    = $franchiseTax;    }
                if (Schema::hasColumn('bills', 'arrears'))               { $data['arrears']          = $arrears;         }
                if (Schema::hasColumn('bills', 'others'))                { $data['others']           = $others;          }
                if (Schema::hasColumn('bills', 'total_due'))             { $data['total_due']        = $totalDue;        }
                if (Schema::hasColumn('bills', 'amount_after_due_date')) { $data['amount_after_due_date'] = $afterDue;   }
                if (Schema::hasColumn('bills', 'meter_reader_date'))     { $data['meter_reader_date']    = $meterReaderDate; }

                if (Schema::hasColumn('bills', 'reading_id') && isset($reading)) { $data['reading_id'] = $reading->id; }

                $bill = Bill::create($data);
            });
        } catch (QueryException $e) {
            return back()->withErrors([
                'billing_month' => 'A bill for this consumer and month already exists.'
            ])->withInput();
        }

        // Mirror to consumer portal DB (best-effort)
        $this->withPortalRetry(function () use (
            $consumer,
            $meter,
            $billingMonth,
            $totalDue,
            $dueDate,
            $previousReading,
            $presentReading,
            $usage,
            $franchiseTax,
            $arrears,
            $others,
            $afterDue,
            $meterReaderDate
        ) {
            $portalConsumer = $this->findPortalConsumer($consumer);
            if (!$portalConsumer) {
                return;
            }

            // Resolve portal meter by tag_number if possible
            $portalMeter = null;
            $tag = (string) ($meter->tag_number ?? '');
            if ($tag !== '') {
                $portalMeter = PortalWaterMeter::query()
                    ->where('consumer_id', $portalConsumer->id)
                    ->where('tag_number', $tag)
                    ->orderByDesc('installed_at')
                    ->orderByDesc('id')
                    ->first();
            }

            $portalBill = PortalBill::query()->firstOrNew([
                'consumer_id'    => $portalConsumer->id,
                'billing_month'  => $billingMonth,
            ]);

            // Always set core fields
            $portalBill->water_meter_id = $portalMeter?->id;
            $portalBill->amount         = (float) $totalDue;
            if (!$portalBill->exists) {
                $portalBill->amount_paid = 0;
                $portalBill->status      = 'unpaid';
                $portalBill->due_date    = $dueDate;
            }

            // Best-effort: set breakdown fields only when they exist on the portal schema
            try {
                $schema = Schema::connection('consumer');

                if ($schema->hasColumn('bills', 'previous_reading')) {
                    $portalBill->previous_reading = $previousReading;
                }
                if ($schema->hasColumn('bills', 'present_reading')) {
                    $portalBill->present_reading = $presentReading;
                }
                if ($schema->hasColumn('bills', 'usage_m3')) {
                    $portalBill->usage_m3 = $usage;
                }
                if ($schema->hasColumn('bills', 'franchise_tax')) {
                    $portalBill->franchise_tax = $franchiseTax;
                }
                if ($schema->hasColumn('bills', 'arrears')) {
                    $portalBill->arrears = $arrears;
                }
                if ($schema->hasColumn('bills', 'others')) {
                    $portalBill->others = $others;
                }
                if ($schema->hasColumn('bills', 'total_due')) {
                    $portalBill->total_due = $totalDue;
                }
                if ($schema->hasColumn('bills', 'amount_after_due_date')) {
                    $portalBill->amount_after_due_date = $afterDue;
                }
                if ($schema->hasColumn('bills', 'meter_reader_date')) {
                    $portalBill->meter_reader_date = $meterReaderDate;
                }
            } catch (\Throwable $e) {
                // swallow portal-side schema issues
            }

            $portalBill->save();

            // Notify consumer
            $this->safeCreatePortalNotification(
                (int) $portalConsumer->id,
                'New bill issued',
                sprintf('A new bill for %s has been issued. Amount: ₱%s. Due: %s.',
                    Carbon::parse($billingMonth)->format('F Y'),
                    number_format((float) $totalDue, 2),
                    Carbon::parse($dueDate)->toFormattedDateString()
                )
            );
        });

        return redirect()
            ->route('records.bills')
            ->with('success', sprintf(
                'Bill issued to %s for %s.',
                $consumer->name,
                Carbon::parse($billingMonth)->format('F Y')
            ));
    }

    private function normalizeTag(string $s): string
    {
        return strtoupper(str_replace([' ', '-'], '', $s));
    }

    private function withPortalRetry(callable $fn, int $attempts = 3, int $sleepMs = 150): void
    {
        for ($i = 1; $i <= $attempts; $i++) {
            try {
                DB::connection('consumer')->transaction(function () use ($fn) {
                    try {
                        DB::connection('consumer')->statement('SET SESSION innodb_lock_wait_timeout = 5');
                    } catch (\Throwable $e) {}
                    $fn();
                });
                return;
            } catch (QueryException $e) {
                $errno = $e->errorInfo[1] ?? null;
                $isTimeout = ($errno === 1205) || (stripos((string) $e->getMessage(), 'lock wait timeout') !== false);
                if ($i < $attempts && $isTimeout) {
                    usleep($sleepMs * 1000);
                    continue;
                }
                // Swallow portal errors to avoid admin-side failure
                return;
            } catch (\Throwable $e) {
                // Swallow unexpected portal exceptions (best-effort mirror)
                return;
            }
        }
    }

    private function findPortalConsumer(Consumer $consumer): ?PortalConsumer
    {
        try {
            return PortalConsumer::query()
                ->when(!empty($consumer->email), function ($q) use ($consumer) {
                    $q->where('email', $consumer->email);
                }, function ($q) use ($consumer) {
                    $q->where('name', $consumer->name)
                      ->where('phone', $consumer->phone);
                })
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function safeCreatePortalNotification(int $portalConsumerId, string $title, string $message): void
    {
        try {
            PortalNotification::query()->create([
                'consumer_id' => $portalConsumerId,
                'title' => $title,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            // ignore
        }
    }
}
