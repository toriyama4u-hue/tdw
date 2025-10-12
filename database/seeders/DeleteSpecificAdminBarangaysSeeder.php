<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeleteSpecificAdminBarangaysSeeder extends Seeder
{
    /**
     * Remove unwanted barangay entries from the admin database.
     */
    public function run(): void
    {
        // Names to remove (strict list to avoid accidental deletions)
        $names = [
            '123',
            'Barangay 123',
            'BARANGAY 123',
            'Brgy 123',
            'BRGY 123',
            // Additional seeded demo barangays to remove:
            'Barangay 1',
            'Barangay 2',
            'Barangay 3',
            'BARANGAY 1',
            'BARANGAY 2',
            'BARANGAY 3',
            'Brgy 1',
            'Brgy 2',
            'Brgy 3',
            'BRGY 1',
            'BRGY 2',
            'BRGY 3',
        ];

        DB::table('barangays')->whereIn('name', $names)->delete();
    }
}