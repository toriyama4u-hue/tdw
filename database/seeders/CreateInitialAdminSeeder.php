<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CreateInitialAdminSeeder extends Seeder
{
    /**
     * Create an initial administrator account if none exists.
     */
    public function run(): void
    {
        $email = (string) env('ADMIN_BOOTSTRAP_EMAIL', 'admin@example.com');
        $password = (string) env('ADMIN_BOOTSTRAP_PASSWORD', 'password');
        $username = 'admin';

        // 1) Prefer existing "admin" username if present (idempotent)
        $byUsername = User::query()->where('username', $username)->first();
        if ($byUsername) {
            $byUsername->forceFill([
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => $byUsername->email_verified_at ?: now(),
                // Set a known password to ensure access
                'password' => Hash::make($password),
            ])->save();

            return;
        }

        // 2) Else prefer existing matching email if present
        $byEmail = User::query()->where('email', $email)->first();
        if ($byEmail) {
            // Only set username to 'admin' if not taken by another row
            $usernameTaken = User::query()
                ->where('username', $username)
                ->where('id', '!=', $byEmail->id)
                ->exists();

            $payload = [
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => $byEmail->email_verified_at ?: now(),
                'password' => Hash::make($password),
            ];
            if (!$usernameTaken && empty($byEmail->username)) {
                $payload['username'] = $username;
            }

            $byEmail->forceFill($payload)->save();

            return;
        }

        // 3) Otherwise create a fresh admin
        User::query()->create([
            'name' => 'Administrator',
            'username' => $username,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make($password),
            'role' => 'admin',
            'status' => 'active',
        ]);
    }
}