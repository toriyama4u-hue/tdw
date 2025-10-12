<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SeedAdminBarangays extends Seeder
{
    /**
     * Seed the admin (default) database with the provided Barangay list.
     */
    public function run(): void
    {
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
            DB::table('barangays')->updateOrInsert(
                ['name' => $name],
                [
                    'description' => 'Tagoloan, Misamis Oriental',
                    'status' => 'active',
                ]
            );
        }
    }
}