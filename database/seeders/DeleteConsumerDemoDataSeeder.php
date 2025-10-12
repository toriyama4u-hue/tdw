<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeleteConsumerDemoDataSeeder extends Seeder
{
    /**
     * Remove known demo records from the consumer (separate) MySQL database
     * without affecting real/natural data.
     *
     * Targets:
     * - Consumer with email 'consumer@example.com' or name 'Demo Consumer'
     * - Cascades related water_meters, meter_readings, bills, payments
     * - Optionally removes 'Central' barangay if unused
     * - Cleans up any orphans left behind
     */
    public function run(): void
    {
        DB::connection('consumer')->transaction(function () {
            $conn = DB::connection('consumer');

            // Identify demo consumer(s)
            $demoConsumerIds = $conn->table('consumers')
                ->whereIn('email', ['consumer@example.com'])
                ->orWhere('name', '=', 'Demo Consumer')
                ->pluck('id')
                ->all();

            if (!empty($demoConsumerIds)) {
                // Related bills and payments
                $billIds = $conn->table('bills')
                    ->whereIn('consumer_id', $demoConsumerIds)
                    ->pluck('id')
                    ->all();

                if (!empty($billIds)) {
                    $conn->table('payments')->whereIn('bill_id', $billIds)->delete();
                }

                // Related meters and readings
                $meterIds = $conn->table('water_meters')
                    ->whereIn('consumer_id', $demoConsumerIds)
                    ->pluck('id')
                    ->all();

                if (!empty($meterIds)) {
                    $conn->table('meter_readings')->whereIn('water_meter_id', $meterIds)->delete();
                    $conn->table('bills')->whereIn('water_meter_id', $meterIds)->delete();
                    $conn->table('water_meters')->whereIn('id', $meterIds)->delete();
                }

                // Bills directly tied to consumer_id (if any remain)
                $conn->table('bills')->whereIn('consumer_id', $demoConsumerIds)->delete();

                // Finally delete the consumers
                $conn->table('consumers')->whereIn('id', $demoConsumerIds)->delete();
            }

            // Remove 'Central' barangay if no consumers reference it
            $central = $conn->table('barangays')->where('name', 'Central')->first();
            if ($central) {
                $inUse = $conn->table('consumers')->where('barangay_id', $central->id)->count();
                if ($inUse === 0) {
                    $conn->table('barangays')->where('id', $central->id)->delete();
                }
            }

            // Cleanup orphaned bills (and their payments)
            $orphanBillIds = $conn->table('bills')
                ->leftJoin('consumers', 'bills.consumer_id', '=', 'consumers.id')
                ->whereNull('consumers.id')
                ->pluck('bills.id')
                ->all();

            if (!empty($orphanBillIds)) {
                $conn->table('payments')->whereIn('bill_id', $orphanBillIds)->delete();
                $conn->table('bills')->whereIn('id', $orphanBillIds)->delete();
            }

            // Cleanup payments that point to non-existent bills
            $orphanPaymentIds = $conn->table('payments')
                ->leftJoin('bills', 'payments.bill_id', '=', 'bills.id')
                ->whereNull('bills.id')
                ->pluck('payments.id')
                ->all();

            if (!empty($orphanPaymentIds)) {
                $conn->table('payments')->whereIn('id', $orphanPaymentIds)->delete();
            }

            // Cleanup orphaned readings (missing consumer or meter)
            $orphanReadingIds = $conn->table('meter_readings')
                ->leftJoin('consumers', 'meter_readings.consumer_id', '=', 'consumers.id')
                ->leftJoin('water_meters', 'meter_readings.water_meter_id', '=', 'water_meters.id')
                ->where(function ($q) {
                    $q->whereNull('consumers.id')
                      ->orWhereNull('water_meters.id');
                })
                ->pluck('meter_readings.id')
                ->all();

            if (!empty($orphanReadingIds)) {
                $conn->table('meter_readings')->whereIn('id', $orphanReadingIds)->delete();
            }

            // Cleanup orphaned meters (missing consumer)
            $orphanMeterIds = $conn->table('water_meters')
                ->leftJoin('consumers', 'water_meters.consumer_id', '=', 'consumers.id')
                ->whereNull('consumers.id')
                ->pluck('water_meters.id')
                ->all();

            if (!empty($orphanMeterIds)) {
                $conn->table('water_meters')->whereIn('id', $orphanMeterIds)->delete();
            }
        });
    }
}