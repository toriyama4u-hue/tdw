<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeleteAdminDemoDataSeeder extends Seeder
{
    /**
     * Remove known demo records from the admin database without affecting real data.
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Known demo consumers created by DatabaseSeeder
            $demoConsumerEmails = [
                'juan@example.com',
                'maria@example.com',
                'pedro@example.com',
            ];

            $demoConsumerIds = DB::table('consumers')
                ->whereIn('email', $demoConsumerEmails)
                ->pluck('id')
                ->all();

            if (!empty($demoConsumerIds)) {
                // Deleting consumers will cascade to water_meters, meter_readings, bills, and payments
                DB::table('consumers')->whereIn('id', $demoConsumerIds)->delete();
            }

            // Remove demo water meters by well-known serial numbers (in case consumers were changed)
            DB::table('water_meters')
                ->whereIn('serial_number', ['WM001','WM002','WM003'])
                ->delete();

            // Clean up any orphaned bills/payments left behind (should be rare)
            $orphanBillIds = DB::table('bills')
                ->leftJoin('consumers', 'bills.consumer_id', '=', 'consumers.id')
                ->whereNull('consumers.id')
                ->pluck('bills.id')
                ->all();

            if (!empty($orphanBillIds)) {
                DB::table('payments')->whereIn('bill_id', $orphanBillIds)->delete();
                DB::table('bills')->whereIn('id', $orphanBillIds)->delete();
            }

            // Remove demo users created by DatabaseSeeder
            DB::table('users')
                ->whereIn('email', [
                    'admin@example.com',
                    'staff@example.com',
                    'reader@example.com',
                    'consumer@example.com',
                ])
                ->delete();
        });
    }
}