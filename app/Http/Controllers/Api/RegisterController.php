<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    /**
     * POST /api/register
     * Create a meter_reader user (status=active) and return a Sanctum personal access token.
     *
     * Body (JSON or form):
     * - username: required, unique
     * - password: required, min:6
     * - password_confirmation: required, must match password
     * - name: optional (display name)
     * - device_name: optional, defaults to 'mobile'
     *
     * Response:
     * { ok: true, token: "...", user: { id, name, role } }
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username'              => ['required', 'string', 'min:3', 'max:255', 'unique:users,username'],
            'password'              => ['required', 'string', 'min:6', 'confirmed'],
            'name'                  => ['nullable', 'string', 'max:255'],
            'device_name'           => ['nullable', 'string', 'max:255'],
        ]);

        $username   = trim($validated['username']);
        $password   = $validated['password'];
        $name       = $validated['name'] ?? null;
        $deviceName = $validated['device_name'] ?? 'mobile';

        // Create user as meter_reader (active)
        // Password is hashed automatically via User::$casts (password => 'hashed')
        $user = User::create([
            'username'  => $username,
            'name'      => $name,
            'email'     => null,
            'password'  => $password,
            'role'      => 'meter_reader',
            'status'    => 'active',
        ]);

        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'ok'    => true,
            'token' => $token,
            'user'  => [
                'id'   => $user->id,
                'name' => $user->display_name,
                'role' => $user->role,
            ],
        ], 201);
    }
}