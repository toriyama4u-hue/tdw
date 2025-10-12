<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\MeterReading;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use App\ConsumerPortal\Models\Bill as PortalBill;
use App\ConsumerPortal\Models\MeterReading as PortalMeterReading;
use App\ConsumerPortal\Models\Consumer as PortalConsumer;
use App\ConsumerPortal\Models\WaterMeter as PortalWaterMeter;
use App\ConsumerPortal\Models\PortalNotification;

class ReadingApprovalsController extends Controller
{
    /**
     * List pending meter readings for admin review/approval.
     */
    public function index(Request $request)
    {
        $query = MeterReading::query()
            ->with(['consumer', 'waterMeter', 'reader'])
            ->whereIn('status', ['pending', 'rejected']);

        if ($request->filled('search')) {
            $s = trim((string) $request->string('search'));
            $query->where(function ($w) use ($s) {
                $w->whereHas('consumer', fn ($c) => $c->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('waterMeter', function ($wm) use ($s) {
                      $wm->where('serial_number', 'like', "%{$s}%")
                         ->orWhere('tag_number', 'like', "%{$s}%");
                  })
                  ->orWhere('reading_date', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $readings = $query->orderByDesc('created_at')->paginate(config('pagination.per_page', 10))->withQueryString();

        // Pre-compute display photo URLs without adapter-specific calls (linter-safe)
        $diskName = config('filesystems.readings_disk', env('READINGS_DISK', env('FILESYSTEM_DISK', 'public')));
        $diskConfig = config("filesystems.disks.$diskName", []);
        $baseUrl = isset($diskConfig['url']) ? rtrim($diskConfig['url'], '/') : null;

        $items = $readings->getCollection()->map(function (MeterReading $r) use ($baseUrl) {
            $photoUrl = null;
            if ($r->photo_path && $baseUrl) {
                $photoUrl = $baseUrl . '/' . ltrim($r->photo_path, '/');
            }
            return (object) [
                'reading' => $r,
                'photo_url' => $photoUrl,
            ];
        });

        return view('admin.reading_approvals', [
            'readings' => $readings,
            'items'    => $items,
        ]);
    }

    /**
     * Approve a reading, mark validated, and create/update a bill for the billing month.
     */
    public function approve(Request $request, MeterReading $reading)
    {
        Gate::authorize('manage-consumers');

        $validated = $request->validate([
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $approved = $validated['approved_amount'] ? (float) $validated['approved_amount'] : null;

        // Strict gating: require Account Number and Tag Number before processing approvals
        $reading->loadMissing('consumer', 'waterMeter');
        $acct = (string) ($reading->consumer->account_number ?? '');
        $ctag = (string) ($reading->consumer->current_tag_number ?? '');
        $mtag = (string) ($reading->waterMeter->tag_number ?? '');

        if ($acct === '' || $ctag === '' || $mtag === '') {
            return back()
                ->withErrors(['reading' => 'Approval requires Account Number and Tag Number on consumer and meter.'])
                ->withInput();
        }
        if (strtoupper($mtag) !== strtoupper($ctag)) {
            return back()
                ->withErrors(['reading' => 'Meter Tag Number does not match the consumer Current Tag Number.'])
                ->withInput();
        }

        DB::transaction(function () use ($reading, $approved) {
            // Recalculate volume against the last validated reading on this meter
            $lastValidated = MeterReading::query()
                ->where('water_meter_id', $reading->water_meter_id)
                ->where('status', 'validated')
                ->where('reading_date', '<', $reading->reading_date)
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->first();

            $digits = (int) config('meters.odometer_digits', 5);
            $modulus = pow(10, $digits);
            $prev = $lastValidated ? (float) $lastValidated->reading_value : 0;
            $current = (float) $reading->reading_value;

            // Handle rollover: if current < prev, assume rollover
            if ($current < $prev) {
                $volume = ($modulus - $prev) + $current;
            } else {
                $volume = $current - $prev;
            }

            // For first reading (no last validated), set as baseline: usage = 0
            $volume = $lastValidated ? max(0, $volume) : 0;
            $volumeRounded = round($volume, 3);

            // Compute billing with minimum charge and franchise tax
            $type = strtolower($reading->consumer->type ?? 'residential');
            $cfg = config('billing');
            $rate = (float) data_get($cfg, "rates.$type", data_get($cfg, 'rates.residential', 0));
            $minC = (float) data_get($cfg, "min_charge.$type", data_get($cfg, 'min_charge.residential', 0));
            $frRate = (float) data_get($cfg, 'franchise_tax', 0);
            $penRate = (float) data_get($cfg, "penalties.$type", data_get($cfg, 'penalties.residential', 0));

            // Calculate bill based on actual usage (NO minimum charge, NO overrides)
            // Allow admin override for pre-tax base if provided; otherwise use usage × rate
            $billBeforeTax = !is_null($approved) ? round($approved, 2) : round($volumeRounded * $rate, 2);

            $frTax = round($billBeforeTax * $frRate, 2);
            $finalTotal = round($billBeforeTax + $frTax, 2);
            $afterDue = round($finalTotal * (1 + $penRate), 2);

            $reading->forceFill([
                'volume' => $volumeRounded,
                // store final amount (incl. tax) as approved_amount so mirrors are correct
                'approved_amount' => $finalTotal,
            ]);

            // assigned via forceFill above
            $reading->validated_at = now();
            $reading->validated_by = auth()->id();
            $reading->status = 'validated';
            $reading->save();

            // Determine billing month as first day of month of reading_date
            $billingMonth = $reading->reading_date instanceof \DateTimeInterface
                ? Carbon::instance($reading->reading_date)->copy()->startOfMonth()->toDateString()
                : Carbon::parse((string) $reading->reading_date)->startOfMonth()->toDateString();

            // Create or update bill
            $bill = Bill::query()->firstOrNew([
                'consumer_id'   => $reading->consumer_id,
                'billing_month' => $billingMonth,
            ]);

            // Set/override details
            $bill->water_meter_id = $reading->water_meter_id;
            // Fill only columns that exist to avoid SQL errors on legacy schemas
            $attrs = ['amount' => $finalTotal];
            if (Schema::hasColumn('bills', 'total_due')) {
                $attrs['total_due'] = $finalTotal;
            }
            if (Schema::hasColumn('bills', 'franchise_tax')) {
                $attrs['franchise_tax'] = $frTax;
            }
            if (Schema::hasColumn('bills', 'amount_after_due_date')) {
                $attrs['amount_after_due_date'] = $afterDue;
            }
            // Persist breakdown when columns exist (improves Bill Details modal accuracy)
            if (Schema::hasColumn('bills', 'previous_reading')) {
                $attrs['previous_reading'] = round($prev, 3);
            }
            if (Schema::hasColumn('bills', 'present_reading')) {
                $attrs['present_reading'] = round($current, 3);
            }
            if (Schema::hasColumn('bills', 'usage_m3')) {
                $attrs['usage_m3'] = $volumeRounded;
            }
            if (Schema::hasColumn('bills', 'meter_reader_date')) {
                $attrs['meter_reader_date'] = Carbon::parse((string) $reading->reading_date)->toDateString();
            }
            $bill->forceFill($attrs);
            // Maintain amount_paid/status if existing, else defaults handle
            if (!$bill->exists) {
                $bill->amount_paid = 0;
                $bill->status = 'unpaid';
                // optional due date: +15 days from end of month
                $bill->due_date = Carbon::parse($billingMonth)->endOfMonth()->addDays(15)->toDateString();
            }
            $bill->save();
        });
        // Mirror to consumer portal DB (best-effort)
        $reading->refresh();
        $this->withPortalRetry(function () use ($reading) {
            try {
                Log::info('[ApprovalPortalSync] Begin', [
                    'consumer_db' => config('database.connections.consumer.database'),
                    'reading_id' => (int) ($reading->id ?? 0),
                    'admin_consumer_id' => (int) ($reading->consumer_id ?? 0),
                    'water_meter_id' => (int) ($reading->water_meter_id ?? 0),
                ]);
                $reading->loadMissing('consumer', 'waterMeter');
                $adminConsumer = $reading->consumer;
                if (!$adminConsumer) { return; }

                $portalConsumer = $this->findPortalConsumer($adminConsumer);
                if (!$portalConsumer) {
                    // Create portal consumer so that bills/readings can be shown in the portal
                    $portalConsumer = new PortalConsumer();
                    $portalConsumer->forceFill([
                        'name'               => (string) ($adminConsumer->name ?? ''),
                        'email'              => $adminConsumer->email ?? null,
                        'phone'              => $adminConsumer->phone ?? null,
                        'address'            => $adminConsumer->address ?? null,
                        'sitio'              => $adminConsumer->sitio ?? null,
                        'status'             => $adminConsumer->status ?? 'active',
                        'barangay_id'        => $adminConsumer->barangay_id ?? null,
                        'zone_id'            => $adminConsumer->zone_id ?? null,
                        'account_number'     => $adminConsumer->account_number ?? null,
                        'current_tag_number' => $adminConsumer->current_tag_number ?? null,
                    ]);
                    try {
                        $portalConsumer->save();
                        if (class_exists(Log::class)) {
                            Log::info('Portal consumer created during approval sync', [
                                'admin_consumer_id'  => $adminConsumer->id ?? null,
                                'portal_consumer_id' => $portalConsumer->id ?? null,
                            ]);
                        }
                    } catch (\Throwable $e) {
                        // If we cannot create the portal consumer, skip portal sync to avoid breaking admin flow
                        return;
                    }
                }

                // Resolve portal meter by Tag Number (preferred), then by serial_number; create if missing
                $ctag  = (string) ($adminConsumer->current_tag_number ?? '');
                $serial = (string) ($reading->waterMeter->serial_number ?? '');

                $portalMeter = null;

                // Try by tag_number first (if the portal schema supports it)
                if ($ctag !== '') {
                    try {
                        $portalMeter = PortalWaterMeter::query()
                            ->where('consumer_id', $portalConsumer->id)
                            ->where('tag_number', $ctag)
                            ->orderByDesc('installed_at')
                            ->orderByDesc('id')
                            ->first();
                    } catch (\Throwable $e) {
                        // Column might not exist on portal; ignore and fallback to serial
                        $portalMeter = null;
                    }
                }

                // Fallback to serial_number when tag match not found or tag column not present
                if (!$portalMeter && $serial !== '') {
                    $portalMeter = PortalWaterMeter::query()
                        ->where('consumer_id', $portalConsumer->id)
                        ->where('serial_number', $serial)
                        ->orderByDesc('installed_at')
                        ->orderByDesc('id')
                        ->first();
                }

                if (!$portalMeter) {
                    // Create a portal meter so readings appear on the portal dashboard
                    $portalMeter = new PortalWaterMeter();
                    $portalMeter->consumer_id = (int) $portalConsumer->id;

                    // Best-effort set tag_number if portal schema contains it
                    if ($ctag !== '') {
                        try {
                            $portalMeter->tag_number = $ctag;
                        } catch (\Throwable $e) {
                            // ignore if column does not exist
                        }
                    }
                    if ($serial !== '') {
                        $portalMeter->serial_number = $serial;
                    }
                    // Use admin meter installed_at if available, else the reading date
                    $installedAt = $reading->waterMeter->installed_at ?? null;
                    $portalMeter->installed_at = $installedAt
                        ? Carbon::parse((string) $installedAt)->toDateString()
                        : Carbon::parse((string) $reading->reading_date)->toDateString();
                    $portalMeter->save();
                }

                $billingMonth = $reading->reading_date instanceof \DateTimeInterface
                    ? Carbon::instance($reading->reading_date)->copy()->startOfMonth()->toDateString()
                    : Carbon::parse((string) $reading->reading_date)->startOfMonth()->toDateString();

                // Upsert portal reading (validated)
                if ($portalMeter) {
                    $portalReading = PortalMeterReading::query()->firstOrNew([
                        'consumer_id'    => $portalConsumer->id,
                        'water_meter_id' => $portalMeter->id,
                        'reading_date'   => Carbon::parse((string) $reading->reading_date)->toDateString(),
                    ]);
                    $portalReading->volume = round((float) $reading->volume, 3);
                    $portalReading->status = 'validated';
                    $portalReading->save();
                    Log::info('[ApprovalPortalSync] Portal reading upserted', [
                        'portal_consumer_id' => (int) $portalConsumer->id,
                        'portal_meter_id' => (int) $portalMeter->id,
                        'reading_date' => Carbon::parse((string) $reading->reading_date)->toDateString(),
                        'volume' => (float) $portalReading->volume,
                        'status' => (string) $portalReading->status,
                    ]);
                }

                // Upsert portal bill
                $portalBill = PortalBill::query()->firstOrNew([
                    'consumer_id'   => $portalConsumer->id,
                    'billing_month' => $billingMonth,
                ]);
                $portalBill->water_meter_id = $portalMeter?->id;
                $portalBill->amount = round((float) $reading->approved_amount, 2);
                // Mirror breakdown fields to portal when supported by schema
                try { $portalBill->usage_m3 = round((float) $reading->volume, 3); } catch (\Throwable $e) {}
                try { $portalBill->meter_reader_date = Carbon::parse((string) $reading->reading_date)->toDateString(); } catch (\Throwable $e) {}
                try { $portalBill->total_due = round((float) $reading->approved_amount, 2); } catch (\Throwable $e) {}
                // Compute and set amount_after_due_date if penalties config is available
                try {
                    $type = strtolower($reading->consumer->type ?? 'residential');
                    $penRate = (float) data_get(config('billing'), "penalties.$type", data_get(config('billing'), 'penalties.residential', 0));
                    $aad = $penRate > 0 ? round((float) $portalBill->amount * (1 + $penRate), 2) : (float) $portalBill->amount;
                    $portalBill->amount_after_due_date = $aad;
                } catch (\Throwable $e) {}

                // Attempt to include reading values if portal schema supports it
                try {
                    // Previous reading from last validated admin reading for the same meter (best-effort)
                    $lastValidated = MeterReading::query()
                        ->where('water_meter_id', $reading->water_meter_id)
                        ->where('status', 'validated')
                        ->where('reading_date', '<', $reading->reading_date)
                        ->orderByDesc('reading_date')
                        ->orderByDesc('id')
                        ->first();
                    if ($lastValidated) { $portalBill->previous_reading = round((float) $lastValidated->reading_value, 3); }
                    $portalBill->present_reading = round((float) $reading->reading_value, 3);
                } catch (\Throwable $e) {}

                if (!$portalBill->exists) {
                    $portalBill->amount_paid = 0;
                    $portalBill->status = 'unpaid';
                    $portalBill->due_date = Carbon::parse($billingMonth)->endOfMonth()->addDays(15)->toDateString();
                }
                $portalBill->save();
                Log::info('[ApprovalPortalSync] Portal bill upserted', [
                    'portal_consumer_id' => (int) $portalConsumer->id,
                    'billing_month' => $billingMonth,
                    'amount' => (float) $portalBill->amount,
                    'due_date' => (string) $portalBill->due_date,
                    'status' => (string) $portalBill->status,
                ]);

                // Notify consumer in portal
                $this->safeCreatePortalNotification(
                    (int) $portalConsumer->id,
                    'Reading validated',
                    sprintf(
                        'Your reading on %s has been validated. Volume: %s m³.',
                        Carbon::parse((string) $reading->reading_date)->toFormattedDateString(),
                        number_format((float) $reading->volume, 3)
                    )
                );

                $this->safeCreatePortalNotification(
                    (int) $portalConsumer->id,
                    'Bill created/updated',
                    sprintf(
                        'Your bill for %s is ₱%s due %s.',
                        Carbon::parse($billingMonth)->format('F Y'),
                        number_format((float) $portalBill->amount, 2),
                        Carbon::parse((string) $portalBill->due_date)->toFormattedDateString()
                    )
                );
            } catch (\Throwable $e) {
                try {
                    Log::error('[ApprovalPortalSync] Portal mirror failed', [
                        'reading_id' => (int) ($reading->id ?? 0),
                        'admin_consumer_id' => (int) ($reading->consumer_id ?? 0),
                        'error' => $e->getMessage(),
                    ]);
                } catch (\Throwable $ignore) {
                }
                return;
            }
        });

        return back()->with('success', 'Reading approved and bill created/updated.');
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

    private function findPortalConsumer(\App\Models\Consumer $consumer): ?PortalConsumer
    {
        try {
            // Strict identifier matching: only via account_number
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

    /**
     * Reject a reading with a reason.
     */
    public function reject(Request $request, MeterReading $reading)
    {
        Gate::authorize('manage-consumers');

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1024'],
        ]);

        $reading->rejection_reason = $validated['rejection_reason'];
        $reading->validated_at = now();
        $reading->validated_by = auth()->id();
        $reading->status = 'rejected';
        $reading->save();

        return back()->with('warning', 'Reading rejected.');
    }
}
