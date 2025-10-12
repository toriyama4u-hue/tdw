<?php

namespace App\Http\Controllers\ConsumerPortal;

use App\Http\Controllers\Controller;
use App\ConsumerPortal\Models\Consumer;
use App\ConsumerPortal\Models\Barangay as ConsumerBarangay;
use App\Models\Barangay as AdminBarangay;
use App\Models\Consumer as AdminConsumer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\ConsumerPortal\Models\WaterMeter as PortalWaterMeter;
use App\ConsumerPortal\Models\MeterReading as PortalMeterReading;
use App\ConsumerPortal\Models\Bill as PortalBill;
use App\Models\MeterReading as AdminMeterReading;
use App\Models\Bill as AdminBill;
use App\Models\WaterMeter as AdminWaterMeter;

class ConsumerBaseController extends Controller
{
    /**
     * Ensure the authenticated user is a consumer.
     */
    protected function assertConsumerRole(): void
    {
        /** @var User|null $user */
        $user = Auth::guard('consumer')->user();
        if (!$user || (string) $user->getAttribute('role') !== 'consumer') {
            abort(403);
        }
    }

    /**
     * Resolve the authenticated user's Consumer profile from the consumer database.
     * Strategy:
     *  - Use session-cached consumer.profile_id if valid.
     *  - Prefer email match when available.
     *  - Fallback to name + mapped barangay when email is empty.
     *  - If still not found and email exists, create a minimal profile to allow portal access.
     */
    protected function me(): Consumer
    {
        $this->assertConsumerRole();

        /** @var User $user */
        $user = Auth::guard('consumer')->user();

        // Get identity details early for cache validation
        $email = trim((string) ($user->getAttribute('email') ?? ''));
        $name = (string) ($user->getAttribute('name') ?? '');
        $email = trim((string) ($user->getAttribute('email') ?? ''));
        $name = (string) ($user->getAttribute('name') ?? '');

        // Session cache to avoid repeated lookups, but validate alignment with Admin consumer mapping
        $cacheKey = 'consumer.profile_id';
        $cachedId = (int) (session()->get($cacheKey) ?? 0);
        if ($cachedId > 0) {
            $cached = Consumer::query()->find($cachedId);
            if ($cached) {
                $mismatch = false;
                if ($email !== '') {
                    try {
                        $adminConsumer = AdminConsumer::query()->where('email', $email)->first();
                        if ($adminConsumer && !empty($adminConsumer->account_number)) {
                            $cachedAcct = (string) ($cached->account_number ?? '');
                            if ($cachedAcct !== (string) $adminConsumer->account_number) {
                                $mismatch = true;
                            }
                        }
                    } catch (\Throwable $e) {}
                }
                if (!$mismatch) {
                    return $cached;
                }
                // Clear cache and recompute resolution when mismatched
                try { session()->forget($cacheKey); } catch (\Throwable $e) {}
            }
        }
 
        // 0) Prefer resolving via Admin Consumer account_number to ensure exact mapping to portal data
        if ($email !== '') {
            try {
                $adminConsumer = AdminConsumer::query()->where('email', $email)->first();
            } catch (\Throwable $e) {
                $adminConsumer = null;
            }
            if ($adminConsumer && ($adminConsumer->account_number ?? '') !== '') {
                $byAccount = Consumer::query()
                    ->where('account_number', (string) $adminConsumer->account_number)
                    ->first();
                if ($byAccount) {
                    // Align tag if admin has it (best-effort; swallow errors)
                    try {
                        $adminTag = (string) ($adminConsumer->current_tag_number ?? '');
                        if ($adminTag !== '' && (string) ($byAccount->current_tag_number ?? '') !== $adminTag) {
                            $byAccount->current_tag_number = $adminTag;
                            $byAccount->save();
                        }
                    } catch (\Throwable $e) {}
                    session()->put($cacheKey, (int) $byAccount->getAttribute('id'));
                    return $byAccount;
                }
            }
        }
 
        // 1) Email-first lookup (exact), align identifiers from Admin consumer if available
        if ($email !== '') {
            $byEmail = Consumer::query()
                ->where('email', $email)
                ->orderByDesc('id')
                ->first();

            if ($byEmail) {
                // If we have the Admin consumer, align account_number / current_tag_number for consistency
                if (isset($adminConsumer) && $adminConsumer) {
                    try {
                        $adminAcct = (string) ($adminConsumer->account_number ?? '');
                        if ($adminAcct !== '' && (string) ($byEmail->account_number ?? '') !== $adminAcct) {
                            $byEmail->account_number = $adminAcct;
                        }
                        $adminTag = (string) ($adminConsumer->current_tag_number ?? '');
                        if ($adminTag !== '' && (string) ($byEmail->current_tag_number ?? '') !== $adminTag) {
                            $byEmail->current_tag_number = $adminTag;
                        }
                        if ($byEmail->isDirty(['account_number','current_tag_number'])) {
                            $byEmail->save();
                        }
                    } catch (\Throwable $e) {}
                }
                session()->put($cacheKey, (int) $byEmail->getAttribute('id'));
                return $byEmail;
            }
        }

        // 2) Fallback: name + mapped barangay (admin -> consumer by name)
        $consumerBarangayId = null;
        try {
            $adminBarangayId = $user->getAttribute('barangay_id');
            if ($adminBarangayId) {
                $adminBarangay = AdminBarangay::query()->find($adminBarangayId, ['id', 'name']);
                if ($adminBarangay && ($adminBarangay->name ?? null)) {
                    $cBarangay = ConsumerBarangay::query()
                        ->where('name', (string) $adminBarangay->name)
                        ->first(['id']);
                    if ($cBarangay) {
                        $consumerBarangayId = (int) $cBarangay->getAttribute('id');
                    }
                }
            }
        } catch (\Throwable $e) {
            // ignore mapping errors
        }

        $query = Consumer::query()
            ->where('name', $name);

        if ($consumerBarangayId) {
            $query->where('barangay_id', $consumerBarangayId);
        }

        $fallback = $query->orderByDesc('id')->first();
        if ($fallback) {
            try {
                session()->put($cacheKey, (int) $fallback->getAttribute('id'));
                if ($email === '') {
                    Log::warning('[ConsumerBaseController] Resolved consumer by name+barangay for user without email', [
                        'user_id' => (int) $user->getAttribute('id'),
                        'name' => $name,
                        'admin_barangay_id' => (int) ($user->getAttribute('barangay_id') ?? 0),
                        'consumer_barangay_id' => $consumerBarangayId,
                        'consumer_id' => (int) $fallback->getAttribute('id'),
                    ]);
                }
            } catch (\Throwable $e) {}
            return $fallback;
        }

        // 3) As a last resort: when email exists but no profile, create a minimal profile
        if ($email !== '') {
            try {
                $new = Consumer::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'status' => 'active',
                    'barangay_id' => $consumerBarangayId,
                    'account_number' => isset($adminConsumer) && $adminConsumer ? ($adminConsumer->account_number ?? null) : null,
                    'current_tag_number' => isset($adminConsumer) && $adminConsumer ? ($adminConsumer->current_tag_number ?? null) : null,
                ]);
                session()->put($cacheKey, (int) $new->getAttribute('id'));
                Log::info('[ConsumerBaseController] Created missing consumer profile from user', [
                    'user_id' => (int) $user->getAttribute('id'),
                    'consumer_id' => (int) $new->getAttribute('id'),
                    'email' => $email,
                    'barangay_id' => $consumerBarangayId,
                    'account_number' => $new->account_number,
                ]);
                return $new;
            } catch (\Throwable $e) {
                Log::error('[ConsumerBaseController] Failed to create consumer profile', [
                    'user_id' => (int) $user->getAttribute('id'),
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        abort(404, 'Consumer profile not found for your account in the consumer database.');
    }

    /**
     * Mirror last 12 months of readings and bills from Admin DB -> Consumer DB for the given portal consumer.
     * Centralized here so all portal pages can trigger on-demand sync when visited.
     */
    protected function ensurePortalDataSynced(Consumer $portalConsumer): void
    {
        try {
            $acct = (string) ($portalConsumer->account_number ?? '');
            if ($acct === '') { return; }

            $adminConsumer = AdminConsumer::query()
                ->where('account_number', $acct)
                ->first();

            if (!$adminConsumer) { return; }

            DB::connection('consumer')->transaction(function () use ($portalConsumer, $adminConsumer) {
                $start = Carbon::now()->startOfMonth()->subMonths(11);
                $end   = Carbon::now()->endOfMonth();

                // Map admin meter_id -> portal meter model
                $meterMap = [];

                // Sync readings (include pending and validated)
                $adminReadings = AdminMeterReading::query()
                    ->where('consumer_id', $adminConsumer->id)
                    ->whereBetween('reading_date', [$start->toDateString(), $end->toDateString()])
                    ->orderBy('reading_date')
                    ->get(['id','water_meter_id','reading_date','volume','status']);

                foreach ($adminReadings as $ar) {
                    $pm = $meterMap['m'.$ar->water_meter_id] ?? null;
                    if (!$pm) {
                        $am = AdminWaterMeter::query()->find($ar->water_meter_id);
                        $serial = $am ? (string) ($am->serial_number ?? '') : '';
                        if ($serial !== '') {
                            $pm = PortalWaterMeter::query()
                                ->where('consumer_id', $portalConsumer->id)
                                ->where('serial_number', $serial)
                                ->orderByDesc('installed_at')
                                ->orderByDesc('id')
                                ->first();
                        }
                        if (!$pm) {
                            $pm = new PortalWaterMeter();
                            $pm->consumer_id = (int) $portalConsumer->id;
                            if ($serial !== '') { $pm->serial_number = $serial; }
                            $installedAt = $am?->installed_at ?? $ar->reading_date;
                            $pm->installed_at = Carbon::parse((string) $installedAt)->toDateString();
                            $pm->save();
                        }
                        $meterMap['m'.$ar->water_meter_id] = $pm;
                    }

                    $rd = Carbon::parse((string) $ar->reading_date)->toDateString();
                    $pr = PortalMeterReading::query()->firstOrNew([
                        'consumer_id'    => $portalConsumer->id,
                        'water_meter_id' => $pm->id,
                        'reading_date'   => $rd,
                    ]);
                    $pr->volume = round((float) ($ar->volume ?? 0), 3);
                    $pr->status = (string) ($ar->status ?? 'pending');
                    $pr->save();
                }

                // Sync bills
                $adminBills = AdminBill::query()
                    ->where('consumer_id', $adminConsumer->id)
                    ->whereBetween('billing_month', [$start->toDateString(), $end->toDateString()])
                    ->orderBy('billing_month')
                    ->get([
                        'id',
                        'water_meter_id',
                        'billing_month',
                        'amount',
                        'amount_paid',
                        'status',
                        'due_date',
                        // breakdown fields mirrored to portal
                        'previous_reading',
                        'present_reading',
                        'usage_m3',
                        'franchise_tax',
                        'arrears',
                        'others',
                        'total_due',
                        'amount_after_due_date',
                        'meter_reader_date',
                    ]);

                foreach ($adminBills as $ab) {
                    $pm = null;
                    if ($ab->water_meter_id) {
                        $pm = $meterMap['m'.$ab->water_meter_id] ?? null;
                        if (!$pm) {
                            $am = AdminWaterMeter::query()->find($ab->water_meter_id);
                            $serial = $am ? (string) ($am->serial_number ?? '') : '';
                            if ($serial !== '') {
                                $pm = PortalWaterMeter::query()
                                    ->where('consumer_id', $portalConsumer->id)
                                    ->where('serial_number', $serial)
                                    ->orderByDesc('installed_at')
                                    ->orderByDesc('id')
                                    ->first();
                            }
                            if (!$pm) {
                                $pm = new PortalWaterMeter();
                                $pm->consumer_id = (int) $portalConsumer->id;
                                if ($serial !== '') { $pm->serial_number = $serial; }
                                $installedAt = $am?->installed_at ?? $ab->billing_month;
                                $pm->installed_at = Carbon::parse((string) $installedAt)->toDateString();
                                $pm->save();
                            }
                            $meterMap['m'.$ab->water_meter_id] = $pm;
                        }
                    }

                    $bm = Carbon::parse((string) $ab->billing_month)->toDateString();
                    $pb = PortalBill::query()->firstOrNew([
                        'consumer_id'   => $portalConsumer->id,
                        'billing_month' => $bm,
                    ]);
                    $pb->water_meter_id = $pm?->id;

                    // Snapshot from Admin (keep portal view consistent with issued bill)
                    $pb->amount           = round((float) ($ab->amount ?? 0), 2);
                    $pb->amount_paid      = round((float) ($ab->amount_paid ?? 0), 2);
                    $pb->status           = (string) ($ab->status ?? 'unpaid');
                    $pb->due_date         = $ab->due_date ? Carbon::parse((string) $ab->due_date)->toDateString() : null;

                    // Breakdown fields (copy when available)
                    if (isset($ab->previous_reading))      { $pb->previous_reading      = round((float) $ab->previous_reading, 3); }
                    if (isset($ab->present_reading))       { $pb->present_reading       = round((float) $ab->present_reading, 3); }
                    if (isset($ab->usage_m3))              { $pb->usage_m3              = round((float) $ab->usage_m3, 3); }
                    if (isset($ab->franchise_tax))         { $pb->franchise_tax         = round((float) $ab->franchise_tax, 2); }
                    if (isset($ab->arrears))               { $pb->arrears               = round((float) $ab->arrears, 2); }
                    if (isset($ab->others))                { $pb->others                = round((float) $ab->others, 2); }
                    if (isset($ab->total_due))             { $pb->total_due             = round((float) $ab->total_due, 2); }
                    if (isset($ab->amount_after_due_date)) { $pb->amount_after_due_date = round((float) $ab->amount_after_due_date, 2); }
                    if (!empty($ab->meter_reader_date))    { $pb->meter_reader_date     = Carbon::parse((string) $ab->meter_reader_date)->toDateString(); }

                    $pb->save();
                }
            });
        } catch (\Throwable $e) {
            // Ignore sync failures; admin flow already mirrors proactively.
        }
    }
}