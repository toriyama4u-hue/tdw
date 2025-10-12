<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Backfill NULL roles safely to 'staff' (do not change existing non-null roles)
        try {
            DB::table('users')->whereNull('role')->update(['role' => 'staff']);
        } catch (\Throwable $e) {
            // ignore in case users table not present yet in some environments
        }

        // Change the default for role to 'staff' (avoid DBAL by issuing vendor-specific SQL)
        try {
            $driver = DB::connection()->getDriverName();

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE users MODIFY role VARCHAR(255) NOT NULL DEFAULT 'staff'");
            } elseif ($driver === 'pgsql') {
                DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'staff'");
            } elseif ($driver === 'sqlsrv') {
                // SQL Server requires handling default constraints explicitly; attempt safe add if none
                // You may need to drop an existing default constraint manually if present.
                DB::statement("ALTER TABLE users ADD CONSTRAINT DF_users_role DEFAULT 'staff' FOR role");
            } else {
                // sqlite: altering column default is non-trivial; rely on model-level safeguard
            }
        } catch (\Throwable $e) {
            // Fallback is enforced in App\Models\User::booted()
        }
    }

    public function down(): void
    {
        // Revert default back to 'admin' to mirror original migration intent
        try {
            $driver = DB::connection()->getDriverName();

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE users MODIFY role VARCHAR(255) NOT NULL DEFAULT 'admin'");
            } elseif ($driver === 'pgsql') {
                DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'admin'");
            } elseif ($driver === 'sqlsrv') {
                // Reverting may require dropping DF_users_role and adding a new default constraint for 'admin'
                // Left intentionally minimal to avoid destructive operations.
            } else {
                // sqlite: no-op
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }
};