<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['required', Rule::in(['android', 'ios', 'web'])],
        ]);

        $user = $request->user();
        $existing = DeviceToken::where('token', $data['token'])->first();

        // Token milik akun lain tidak boleh diambil alih (device berpindah akun harus logout dulu).
        if ($existing && (int) $existing->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Token already registered to another user.'], 409);
        }

        if ($existing) {
            $existing->update(['platform' => $data['platform']]);
            return response()->json(['message' => 'Device token updated.'], 200);
        }

        DeviceToken::create(['user_id' => $user->id, 'token' => $data['token'], 'platform' => $data['platform']]);

        return response()->json(['message' => 'Device token registered.'], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string']]);

        // Hanya token milik user login; token user lain/tenant lain tidak tersentuh.
        DeviceToken::where('user_id', $request->user()->id)->where('token', $data['token'])->delete();

        return response()->json(['message' => 'Device token removed.']);
    }
}
