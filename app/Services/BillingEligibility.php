<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Consumer;
use App\Models\MeterReading;
use App\Models\WaterMeter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class BillingEligibility
{
    /**
     * Evaluate eligibility for issuing a bill for a consumer for a given month and meter.
     * Returns:
     * - eligible: bool
     * - reasons: string[]
     * - meter: WaterMeter|null
     * - reading: MeterReading|null (latest validated reading within the month)
     * - previous_value: float (validated previous reading value; if none, set to present as baseline)
     * - billing_month: string (Y-m-01)
     */
    public function evaluate(Consumer $consumer, Carbon $month, ?int $waterMeterId = null): array
    {
        $reasons = [];
        $eligible = true;

        $billingMonth = $month->copy()->startOfMonth();
        $billingMonthDate = $billingMonth->toDateString();
        $monthStart = $billingMonth->copy();
        $monthEnd = $billingMonth->copy()->endOfMonth();

        // 1) Must have identifiers
        if (empty($consumer->account_number) || empty($consumer->current_tag_number)) {
            $eligible = false;
            $reasons[] = 'Missing Account Number and/or Tag Number';
        }

        // 2) Resolve meter
        $meter = null;
        if ($waterMeterId) {
            $meter = WaterMeter::find($waterMeterId);
            if (!$meter || $meter->consumer_id !== $consumer->id) {
                $eligible = false;
                $reasons[] = 'Selected meter does not belong to consumer';
            }
        } else {
            // Prefer meter matching consumer current tag, else latest with tag
            $meter = WaterMeter::query()
                ->where('consumer_id', $consumer->id)
                ->whereNotNull('tag_number')
                ->orderByRaw("CASE WHEN UPPER(tag_number) = UPPER(?) THEN 0 ELSE 1 END", [(string)($consumer->current_tag_number ?? '')])
                ->orderByDesc('installed_at')
                ->orderByDesc('id')
                ->first();
        }

        if (!$meter || empty($meter->tag_number)) {
            $eligible = false;
            $reasons[] = 'No tagged meter';
        }

        // 3) Already billed for month?
        $alreadyBilled = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->whereDate('billing_month', $billingMonthDate)
            ->exists();

        if ($alreadyBilled) {
            $eligible = false;
            $reasons[] = 'Already billed for this month';
        }

        // 4) Find latest validated reading within the month
        $reading = null;
        $prevValue = 0.0;
        if ($meter) {
            $reading = MeterReading::query()
                ->where('water_meter_id', $meter->id)
                ->where('status', 'validated')
                ->whereBetween('reading_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->first();

            if (!$reading) {
                $eligible = false;
                $reasons[] = 'No Approved reading for the selected month';
            } else {
                // If bills.reading_id column exists, ensure this reading is not linked already
                if (Schema::hasColumn('bills', 'reading_id')) {
                    $linked = Bill::query()->where('reading_id', $reading->id)->exists();
                    if ($linked) {
                        $eligible = false;
                        $reasons[] = 'Latest reading already linked to a bill';
                    }
                }

                // Previous validated reading strictly before this one
                $prev = MeterReading::query()
                    ->where('water_meter_id', $meter->id)
                    ->where('status', 'validated')
                    ->where('reading_date', '<', (string) $reading->reading_date)
                    ->orderByDesc('reading_date')
                    ->orderByDesc('id')
                    ->first();

                if ($prev && $prev->reading_value !== null) {
                    $prevValue = (float) $prev->reading_value;
                } else {
                    // First-bill baseline: use present as baseline to produce usage 0
                    $prevValue = (float) ($reading->reading_value ?? 0.0);
                }
            }
        }

        return [
            'eligible' => $eligible && empty($reasons),
            'reasons' => $reasons,
            'meter' => $meter,
            'reading' => $reading,
            'previous_value' => $prevValue,
            'billing_month' => $billingMonthDate,
        ];
    }

    /**
     * Convenience: find the latest validated reading within a month for a meter.
     */
    public function latestMonthlyReading(int $waterMeterId, Carbon $month): ?MeterReading
    {
        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        return MeterReading::query()
            ->where('water_meter_id', $waterMeterId)
            ->where('status', 'validated')
            ->whereBetween('reading_date', [$start, $end])
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();
    }
}