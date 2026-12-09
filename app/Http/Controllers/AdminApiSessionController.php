<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AdminApiSessionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password) || ! $user->is_admin) {
            return response()->json(['message' => 'Sikertelen adminisztrátori belépés.'], 401);
        }

        $token = bin2hex(random_bytes(32));
        Cache::put('carhub-admin:'.hash('sha256', $token), $user->id, now()->addHours(4));

        return response()->json(['token' => $token, 'expires_in' => 14400], 201)
            ->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request): Response
    {
        Cache::forget('carhub-admin:'.hash('sha256', $request->bearerToken()));

        return response()->noContent();
    }
}
