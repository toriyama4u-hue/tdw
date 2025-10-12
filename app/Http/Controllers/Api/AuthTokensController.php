<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthTokensController extends Controller
{
    /**
     * POST /api/tokens or /api/login
     * Issue a Sanctum personal access token for meter_reader users.
     *
     * Body (JSON or form):
     * - login OR username: email or username
     * - password: string
     * - device_name: optional, defaults to 'mobile'
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login'       => ['nullable', 'string', 'max:255'],
            'username'    => ['nullable', 'string', 'max:255'],
            'password'    => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $login = $validated['login'] ?? $validated['username'] ?? null;
        if (!$login || trim($login) === '') {
            return response()->json(['ok' => false, 'message' => 'Provide login or username.'], 422);
        }

        $password = $validated['password'];
        $deviceName = $validated['device_name'] ?? 'mobile';

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json(['ok' => false, 'message' => 'Invalid credentials.'], 401);
        }

        if (!$user->isMeterReader()) {
            return response()->json(['ok' => false, 'message' => 'Only meter_reader accounts can request tokens.'], 403);
        }

        if ((string) ($user->status ?? 'active') !== 'active') {
            return response()->json(['ok' => false, 'message' => 'Account is not active.'], 403);
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'ok' => true,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->display_name,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * DELETE /api/tokens/current
     * Revoke the current access token.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json(['ok' => true]);
    }
}