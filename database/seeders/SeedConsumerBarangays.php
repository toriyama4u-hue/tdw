<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SeedConsumerBarangays extends Seeder
{
    /**
     * Seed the consumer connection with the provided Barangay list.
     */
    public function run(): void
    {
        $conn = DB::connection('consumer');

        $items = [
            'Baluarte',
            'Casinglot',
            'Gracia',
            'Mohon',
            'Natumolan',
            'Poblacion',
            'Rosario',
            'Santa Ana',
            'Santa Cruz',
            'Sugbongcogon',
        ];

        foreach ($items as $name) {
            $conn->table('barangays')->updateOrInsert(
                ['name' => $name],
                [
                    'description' => null,
                    'status' => 'active',
                ]
            );
        }
    }
}