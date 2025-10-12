<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consumer;
use App\Models\MeterReading;
use App\Models\WaterMeter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use App\ConsumerPortal\Models\Consumer as PortalConsumer;
use App\ConsumerPortal\Models\WaterMeter as PortalWaterMeter;
use App\ConsumerPortal\Models\MeterReading as PortalMeterReading;
use App\ConsumerPortal\Models\PortalNotification;

class ManualReadingsController extends Controller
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

        return view('readings.select_consumer', compact('consumers', 'q'));
    }

    public function create(Request $request)
    {
        $this->authorizeManage();

        $consumerId = (int) $request->query('consumer', 0);
        if ($consumerId <= 0) {
            return redirect()->route('readings.manual.select_consumer')->with('warning', 'Select a consumer to add a reading.');
        }

        $consumer = Consumer::with(['waterMeters' => function ($q) {
            $q->whereNotNull('tag_number')
              ->orderByDesc('installed_at')
              ->orderByDesc('id');
        }])->find($consumerId);

        if (!$consumer) {
            return redirect()->route('readings.manual.select_consumer')->with('error', 'Consumer not found.');
        }

        if (empty($consumer->account_number) || empty($consumer->current_tag_number)) {
            return redirect()->route('readings.manual.select_consumer')->with('error', 'This consumer has no issued identifiers yet.');
        }

        $meters = $consumer->waterMeters;
        if ($meters->isEmpty()) {
            return redirect()->route('readings.manual.select_consumer')->with('error', 'This consumer has no tagged meter. Issue a Tag Number first.');
        }

        $defaultMeterId = optional($meters->firstWhere('tag_number', $consumer->current_tag_number))->id ?? $meters->first()->id;
        $defaultReadingDate = Carbon::now()->toDateString();

        // Build a map of last validated reading_value per meter for UX prefill and preview
        $meterIds = $meters->pluck('id')->all();
        $lastByMeter = [];
        if (!empty($meterIds)) {
            $rows = MeterReading::query()
                ->select(['water_meter_id', 'reading_value', 'reading_date', 'id'])
                ->whereIn('water_meter_id', $meterIds)
                ->where('status', 'validated')
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->get();

            foreach ($rows as $row) {
                $wid = (int) ($row->water_meter_id ?? 0);
                if (!array_key_exists($wid, $lastByMeter)) {
                    $lastByMeter[$wid] = is_null($row->reading_value) ? 0.0 : (float) $row->reading_value;
                }
            }
        }
        $defaultPrev = (float) ($lastByMeter[$defaultMeterId] ?? 0.0);
        $defaultReadingValue = number_format($defaultPrev, 3, '.', '');

        $prompt = 'Enter the current cumulative meter reading. The system will automatically compute consumption by subtracting the last recorded reading.';

        return view('readings.create', [
            'consumer' => $consumer,
            'meters' => $meters,
            'defaultMeterId' => $defaultMeterId,
            'defaultReadingDate' => $defaultReadingDate,
            'lastByMeter' => $lastByMeter,
            'defaultPrev' => $defaultPrev,
            'defaultReadingValue' => $defaultReadingValue,
            'pagePrompt' => $prompt,
            'odometerDigits' => (int) config('meters.odometer_digits', 5),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'consumer_id'     => ['required', 'integer', 'exists:consumers,id'],
            'water_meter_id'  => ['required', 'integer', 'exists:water_meters,id'],
            'reading_date'    => ['required', 'date'],
            'reading_value'   => ['required', 'numeric', 'min:0'],
        ]);

        $consumer = Consumer::findOrFail((int) $validated['consumer_id']);
        $meter    = WaterMeter::findOrFail((int) $validated['water_meter_id']);

        if ($meter->consumer_id !== $consumer->id) {
            return back()->withErrors(['water_meter_id' => 'Selected meter does not belong to this consumer.'])->withInput();
        }
        if (empty($meter->tag_number)) {
            return back()->withErrors(['water_meter_id' => 'Selected meter has no Tag Number.'])->withInput();
        }
        if (empty($consumer->account_number) || empty($consumer->current_tag_number)) {
            return back()->with('error', 'Consumer is missing identifiers (Account or Tag).')->withInput();
        }
        if (strtoupper((string) $meter->tag_number) !== strtoupper((string) $consumer->current_tag_number)) {
            return back()->withErrors(['water_meter_id' => 'Selected meter tag does not match the consumer current tag number.'])->withInput();
        }

        $readingValue = (float) $validated['reading_value'];
        $readingDate  = Carbon::parse($validated['reading_date'])->toDateString();
        
        // MONTHLY RESTRICTION: Check if a reading already exists for this month
        $readingMonth = Carbon::parse($readingDate)->startOfMonth()->toDateString();
        $existingReading = MeterReading::query()
            ->where('consumer_id', $consumer->id)
            ->where('water_meter_id', $meter->id)
            ->whereRaw('DATE_FORMAT(reading_date, "%Y-%m") = ?', [Carbon::parse($readingDate)->format('Y-m')])
            ->first();
            
        if ($existingReading) {
            return back()->withErrors([
                'reading_date' => 'A reading has already been recorded for this month. You can only edit the existing reading.'
            ])->withInput();
        }
    // Get the previous validated reading for validation
        $lastValidated = MeterReading::query()
            ->where('water_meter_id', $meter->id)
            ->where('status', 'validated')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();

        $prev = $lastValidated && $lastValidated->reading_value !== null
            ? (float) $lastValidated->reading_value
            : 0.0;
        
        // VALIDATION: Present reading must be >= previous reading
        if ($readingValue < $prev) {
            return back()->withErrors([
                'reading_value' => 'Invalid input. Present reading cannot be lower than the previous reading (' . number_format($prev, 3) . ').'
            ])->withInput();
        }

        // Odometer digits and modulus
        $digits = (int) config('meters.odometer_digits', 5);
        if ($digits < 1) { $digits = 5; }
        $modulus = 1;
        for ($i = 0; $i < $digits; $i++) { $modulus *= 10; }

        // Baseline for the very first validated reading (no prior): do not charge usage
        if (!$lastValidated) {
            $volume = 0.0;
        } else {
            // Usage with rollover:
            // If current >= previous: usage = current - previous
            // Else: usage = (modulus - previous) + current
            if ($readingValue >= $prev) {
                $volume = round($readingValue - $prev, 3);
            } else {
                $volume = round(($modulus - $prev) + $readingValue, 3);
            }
        }

        $newReading = MeterReading::create([
            'consumer_id'     => $consumer->id,
            'water_meter_id'  => $meter->id,
            'reader_id'       => null, // Admin input, no meter_reader
            'reading_date'    => $readingDate,
            'reading_value'   => $readingValue,
            'volume'          => $volume,
            'status'          => 'pending', // Will go through approvals workflow
        ]);

        // Mirror pending reading to consumer portal (best-effort)
        $this->withPortalRetry(function () use ($consumer, $meter, $newReading, $readingDate) {
            try {
                Log::info('[ManualPortalSync] Begin', [
                    'consumer_db' => config('database.connections.consumer.database'),
                    'admin_consumer_id' => (int) $consumer->id,
                    'water_meter_id' => (int) $meter->id,
                    'reading_date' => (string) $readingDate,
                ]);

                $portalConsumer = $this->findPortalConsumer($consumer);
                if (!$portalConsumer) {
                    $portalConsumer = new PortalConsumer();
                    $portalConsumer->forceFill([
                        'name'               => (string) ($consumer->name ?? ''),
                        'email'              => $consumer->email ?? null,
                        'phone'              => $consumer->phone ?? null,
                        'address'            => $consumer->address ?? null,
                        'sitio'              => $consumer->sitio ?? null,
                        'status'             => $consumer->status ?? 'active',
                        'barangay_id'        => $consumer->barangay_id ?? null,
                        'zone_id'            => $consumer->zone_id ?? null,
                        'account_number'     => $consumer->account_number ?? null,
                        'current_tag_number' => $consumer->current_tag_number ?? null,
                    ]);
                    try {
                        $portalConsumer->save();
                    } catch (\Throwable $e) {
                        return;
                    }
                }

                $ctag  = (string) ($consumer->current_tag_number ?? '');
                $serial = (string) ($meter->serial_number ?? '');

                $portalMeter = null;
                if ($ctag !== '') {
                    try {
                        $portalMeter = PortalWaterMeter::query()
                            ->where('consumer_id', $portalConsumer->id)
                            ->where('tag_number', $ctag)
                            ->orderByDesc('installed_at')
                            ->orderByDesc('id')
                            ->first();
                    } catch (\Throwable $e) {
                        $portalMeter = null;
                    }
                }
                if (!$portalMeter && $serial !== '') {
                    $portalMeter = PortalWaterMeter::query()
                        ->where('consumer_id', $portalConsumer->id)
                        ->where('serial_number', $serial)
                        ->orderByDesc('installed_at')
                        ->orderByDesc('id')
                        ->first();
                }
                if (!$portalMeter) {
                    $portalMeter = new PortalWaterMeter();
                    $portalMeter->consumer_id = (int) $portalConsumer->id;
                    if ($ctag !== '') {
                        try { $portalMeter->setAttribute('tag_number', $ctag); } catch (\Throwable $e) {}
                    }
                    if ($serial !== '') {
                        $portalMeter->serial_number = $serial;
                    }
                    $installedAt = $meter->installed_at ?? null;
                    $portalMeter->installed_at = $installedAt
                        ? Carbon::parse((string) $installedAt)->toDateString()
                        : Carbon::parse((string) $readingDate)->toDateString();
                    $portalMeter->save();
                }

                $portalReading = PortalMeterReading::query()->firstOrNew([
                    'consumer_id'    => $portalConsumer->id,
                    'water_meter_id' => $portalMeter->id,
                    'reading_date'   => Carbon::parse((string) $readingDate)->toDateString(),
                ]);
                $portalReading->volume = round((float) $newReading->volume, 3);
                $portalReading->status = 'pending';
                $portalReading->save();

                $this->safeCreatePortalNotification(
                    (int) $portalConsumer->id,
                    'Reading submitted',
                    sprintf(
                        'Your reading on %s has been submitted and is pending approval.',
                        Carbon::parse((string) $readingDate)->toFormattedDateString()
                    )
                );
            } catch (\Throwable $e) {
                try {
                    Log::error('[ManualPortalSync] Failed', [
                        'admin_consumer_id' => (int) $consumer->id,
                        'error' => $e->getMessage(),
                    ]);
                } catch (\Throwable $ignore) {}
                return;
            }
        });

        return redirect()
            ->route('records.meter_readings')
            ->with('success', sprintf(
                'Reading added for %s (Tag %s) on %s.',
                $consumer->name,
                (string) $meter->tag_number,
                Carbon::parse($readingDate)->toFormattedDateString()
            ));
    }

    public function edit($id)
    {
        $this->authorizeManage();
        
        $reading = MeterReading::with(['consumer', 'waterMeter'])->findOrFail($id);
        
        // Can only edit validated readings
        if ($reading->status !== 'validated') {
            return redirect()->back()->with('error', 'Only validated readings can be edited.');
        }
        
        // Get previous reading for validation
        $previousReading = MeterReading::query()
            ->where('water_meter_id', $reading->water_meter_id)
            ->where('reading_date', '<', $reading->reading_date)
            ->where('status', 'validated')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();
        
        $prevValue = $previousReading ? (float) $previousReading->reading_value : 0.0;
        
        return view('readings.edit', [
            'reading' => $reading,
            'consumer' => $reading->consumer,
            'meter' => $reading->waterMeter,
            'prevValue' => $prevValue,
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeManage();
        
        $reading = MeterReading::with(['consumer', 'waterMeter'])->findOrFail($id);
        
        if ($reading->status !== 'validated') {
            return redirect()->back()->with('error', 'Only validated readings can be edited.');
        }
        
        $validated = $request->validate([
            'reading_value' => ['required', 'numeric', 'min:0'],
            'edit_reason' => ['required', 'string', 'max:500'],
        ]);
        
        $newValue = (float) $validated['reading_value'];
        $oldValue = (float) $reading->reading_value;
        
        // Validation: new value must be >= previous reading
        $previousReading = MeterReading::query()
            ->where('water_meter_id', $reading->water_meter_id)
            ->where('reading_date', '<', $reading->reading_date)
            ->where('status', 'validated')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();
        
        $prev = $previousReading ? (float) $previousReading->reading_value : 0.0;
        
        if ($newValue < $prev) {
            return back()->withErrors([
                'reading_value' => 'Present reading cannot be lower than previous reading (' . number_format($prev, 3) . ').'
            ])->withInput();
        }
        
        // Recalculate usage
        $newUsage = round($newValue - $prev, 3);
        
        DB::transaction(function () use ($reading, $newValue, $newUsage, $oldValue, $validated) {
            // Update reading
            $reading->reading_value = $newValue;
            $reading->volume = $newUsage;
            $reading->save();
            
            // Log the edit
            DB::table('meter_reading_edit_logs')->insert([
                'reading_id' => $reading->id,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'old_volume' => $reading->getOriginal('volume'),
                'new_volume' => $newUsage,
                'reason' => $validated['edit_reason'],
                'edited_by' => auth()->id(),
                'edited_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // RECALCULATE BILL if it exists
            $bill = \App\Models\Bill::where('reading_id', $reading->id)->first();
            
            if ($bill) {
                $this->recalculateBill($bill, $reading);
            }
        });
        
        return redirect()->route('records.meter_readings')
            ->with('success', 'Reading updated successfully. Associated bill has been recalculated.');
    }

    private function recalculateBill($bill, $reading)
    {
        $consumer = $reading->consumer;
        $usage = (float) $reading->volume;
        
        // Get billing config
        $type = strtolower($consumer->type ?? 'residential');
        $rate = (float) config("billing.rates.$type", 7.80);
        $minCharge = (float) config("billing.min_charge.$type", 50.00);
        $frTaxRate = (float) config('billing.franchise_tax', 0.02);
        $penaltyRate = (float) config("billing.penalties.$type", 0.04);
        
        // Recalculate with minimum charge logic
        $calculated = round($usage * $rate, 2);
        $billAmount = max($calculated, $minCharge);
        $franchiseTax = round($billAmount * $frTaxRate, 2);
        $arrears = (float) ($bill->arrears ?? 0);
        $others = (float) ($bill->others ?? 0);
        $totalDue = round($billAmount + $franchiseTax + $arrears + $others, 2);
        $afterDue = round($totalDue * (1 + $penaltyRate), 2);
        
        // Update bill
        $bill->update([
            'usage_m3' => $usage,
            'present_reading' => $reading->reading_value,
            'franchise_tax' => $franchiseTax,
            'total_due' => $totalDue,
            'amount' => $totalDue,
            'amount_after_due_date' => $afterDue,
        ]);
        
        // Sync to consumer portal
        $this->syncBillToPortal($bill, $consumer);
    }

    private function syncBillToPortal($bill, $consumer)
    {
        $this->withPortalRetry(function () use ($bill, $consumer) {
            try {
                $portalConsumer = $this->findPortalConsumer($consumer);
                if (!$portalConsumer) {
                    return;
                }
                
                $portalBill = \App\ConsumerPortal\Models\Bill::query()
                    ->where('consumer_id', $portalConsumer->id)
                    ->whereDate('billing_month', $bill->billing_month)
                    ->first();
                
                if ($portalBill) {
                    $portalBill->update([
                        'usage_m3' => $bill->usage_m3,
                        'present_reading' => $bill->present_reading,
                        'franchise_tax' => $bill->franchise_tax,
                        'total_due' => $bill->total_due,
                        'amount' => $bill->amount,
                        'amount_after_due_date' => $bill->amount_after_due_date,
                    ]);
                    
                    // Notify consumer
                    $this->safeCreatePortalNotification(
                        (int) $portalConsumer->id,
                        'Bill Updated',
                        sprintf('Your bill for %s has been updated due to a reading correction.', 
                            Carbon::parse($bill->billing_month)->format('F Y'))
                    );
                }
            } catch (\Throwable $e) {
                Log::error('[BillSyncToPortal] Failed', [
                    'bill_id' => $bill->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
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
                return;
            } catch (\Throwable $e) {
                return;
            }
        }
    }

    private function findPortalConsumer(Consumer $consumer): ?PortalConsumer
    {
        try {
            $acct = (string) ($consumer->account_number ?? '');
            if ($acct === '') {
                return null;
            }
            return PortalConsumer::query()
                ->where('account_number', $acct)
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
