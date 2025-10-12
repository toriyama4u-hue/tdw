<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('database.default');

        // Skip this migration for SQLite (used in tests) as it contains MySQL-specific syntax
        if ($connection === 'sqlite' || $connection === 'testing') {
            return;
        }

        // Guard: only for MySQL/MariaDB engines that support generated columns.
        // We use a generated VIRTUAL column that is NULL unless assignment is active (active=1 and end_at IS NULL).
        // A UNIQUE index on this column enforces "at most one active assignment per water_meter_id",
        // while allowing unlimited historical rows (NULLs do not violate UNIQUE).
        if (!Schema::hasColumn('meter_reader_assignments', 'uniq_active_water_meter')) {
            DB::statement("
                ALTER TABLE `meter_reader_assignments`
                ADD COLUMN `uniq_active_water_meter` BIGINT
                GENERATED ALWAYS AS (CASE WHEN `active` = 1 AND `end_at` IS NULL THEN `water_meter_id` END) VIRTUAL
            ");
        }

        // Pre-clean duplicates to avoid index creation failure:
        // Keep the earliest active row per meter and close the rest.
        DB::statement("
            UPDATE `meter_reader_assignments` AS mra
            JOIN (
                SELECT `water_meter_id`, MIN(`id`) AS keep_id
                FROM `meter_reader_assignments`
                WHERE `active` = 1 AND `end_at` IS NULL
                GROUP BY `water_meter_id`
            ) AS k
            ON mra.`water_meter_id` = k.`water_meter_id`
            SET mra.`active` = 0,
                mra.`end_at` = IFNULL(mra.`end_at`, NOW())
            WHERE mra.`active` = 1 AND mra.`end_at` IS NULL AND mra.`id` <> k.`keep_id`
        ");

        // Create the unique index (multiple NULLs allowed; enforces uniqueness only when the generated value is NOT NULL)
        // Index name chosen to be deterministic and short enough.
        DB::statement("
            CREATE UNIQUE INDEX `uniq_active_mra_meter`
            ON `meter_reader_assignments` (`uniq_active_water_meter`)
        ");
    }

    public function down(): void
    {
        // Drop the unique index and the generated column
        try {
            DB::statement("DROP INDEX `uniq_active_mra_meter` ON `meter_reader_assignments`");
        } catch (\Throwable $e) {
            // ignore if not exists
        }

        if (Schema::hasColumn('meter_reader_assignments', 'uniq_active_water_meter')) {
            DB::statement("ALTER TABLE `meter_reader_assignments` DROP COLUMN `uniq_active_water_meter`");
        }
    }
};
