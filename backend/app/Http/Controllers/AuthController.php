<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * POST /api/register
     * Registrasi hanya membuat role karyawan; admin dibuat lewat UserController (FR-1.4).
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'site_id' => ['nullable', 'integer'],
        ]);

        $tenantId = (int) $request->header('X-Tenant-ID');
        if (! $tenantId || ! Tenant::whereKey($tenantId)->exists()) {
            return response()->json(['message' => 'Valid X-Tenant-ID header is required.'], 422);
        }

        $request->validate([
            'email' => [Rule::unique('users', 'email')->where('tenant_id', $tenantId)],
        ]);

        $user = User::create([
            'tenant_id' => $tenantId,
            'site_id' => $request->input('site_id'),
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'karyawan',
            'is_active' => true,
            'notification_preferences' => [
                'email' => true,
                'push' => true,
                'sound' => true,
            ],
        ]);

        $token = $user->createToken('device-' . now()->timestamp)->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully.',
            'user' => $user->only(['id', 'name', 'email', 'role', 'site_id']),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    /**
     * POST /api/login
     * Email unik per tenant; kirim X-Tenant-ID untuk memilih tenant.
     * shortcut: tanpa header, ambil user pertama dengan email itu (kompatibel single-tenant).
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $query = User::where('email', $request->email);
        if ($request->filled('tenant_id') || $request->hasHeader('X-Tenant-ID')) {
            $query->where('tenant_id', $request->input('tenant_id', $request->header('X-Tenant-ID')));
        }

        $user = $query->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Account is deactivated.'], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('device-' . now()->timestamp)->plainTextToken;
        $user->update(['last_login_at' => now()]);

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'role', 'tenant_id', 'site_id']),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->only(['id', 'name', 'email', 'role', 'tenant_id', 'site_id', 'phone', 'employee_id']),
        ]);
    }
}