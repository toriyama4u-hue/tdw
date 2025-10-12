<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Ensure username column exists and is nullable temporarily
        if (!Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username')->nullable()->after('name');
            });
        }

        // 2) Backfill unique usernames for all existing users
        $rows = DB::table('users')->select('id', 'name', 'email', 'username')->get();
        foreach ($rows as $row) {
            if (!empty($row->username)) {
                continue;
            }
            $base = mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', (string)($row->name ?? ''))) ?: '';
            if ($base === '' && !empty($row->email)) {
                $base = mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', explode('@', $row->email)[0]));
            }
            if ($base === '') {
                $base = 'user';
            }
            $candidate = $base;
            $suffix = 1;
            while (DB::table('users')->where('username', $candidate)->where('id', '!=', $row->id)->exists()) {
                $candidate = $base . $suffix;
                $suffix++;
            }
            DB::table('users')->where('id', $row->id)->update(['username' => $candidate]);
        }

        // 3) Make username NOT NULL and add unique index (idempotent)
        $connection = config('database.default');
        $driver = config("database.connections.$connection.driver");
        try {
            if (in_array($driver, ['mysql', 'mariadb'])) {
                DB::statement('ALTER TABLE users MODIFY username VARCHAR(255) NOT NULL');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE users ALTER COLUMN username SET NOT NULL');
            } elseif ($driver === 'sqlsrv') {
                DB::statement('ALTER TABLE users ALTER COLUMN username VARCHAR(255) NOT NULL');
            }
        } catch (\Throwable $e) {
            // ignore if already not null
        }
        try {
            DB::statement('ALTER TABLE users ADD UNIQUE users_username_unique (username)');
        } catch (\Throwable $e) {
            // ignore if index already exists
        }

        // 4) Make email nullable
        try {
            if (in_array($driver, ['mysql', 'mariadb'])) {
                DB::statement('ALTER TABLE users MODIFY email VARCHAR(255) NULL');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE users ALTER COLUMN email DROP NOT NULL');
            } elseif ($driver === 'sqlsrv') {
                DB::statement('ALTER TABLE users ALTER COLUMN email VARCHAR(255) NULL');
            }
        } catch (\Throwable $e) {
            // ignore if already nullable
        }
    }

    public function down(): void
    {
        $connection = config('database.default');
        $driver = config("database.connections.$connection.driver");

        // Revert email to NOT NULL
        try {
            if (in_array($driver, ['mysql', 'mariadb'])) {
                DB::statement('ALTER TABLE users MODIFY email VARCHAR(255) NOT NULL');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE users ALTER COLUMN email SET NOT NULL');
            } elseif ($driver === 'sqlsrv') {
                DB::statement('ALTER TABLE users ALTER COLUMN email VARCHAR(255) NOT NULL');
            }
        } catch (\Throwable $e) {
            // ignore if cannot enforce automatically
        }

        // Drop unique index and column
        try {
            DB::statement('ALTER TABLE users DROP INDEX users_username_unique');
        } catch (\Throwable $e) {
            // ignore if index does not exist or different name
        }

        try {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'username')) {
                    $table->dropColumn('username');
                }
            });
        } catch (\Throwable $e) {
            // ignore if already dropped
        }
    }
};