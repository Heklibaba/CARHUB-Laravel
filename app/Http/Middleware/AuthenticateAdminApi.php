<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdminApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $id = $token && preg_match('/^[a-f0-9]{64}$/D', $token)
            ? Cache::get('carhub-admin:'.hash('sha256', $token))
            : null;
        $user = $id === null ? null : User::find($id);
        if (! $user?->is_admin) {
            return response()->json(['message' => 'Érvényes adminisztrátori belépés szükséges.'], 401);
        }

        Auth::setUser($user);

        return $next($request);
    }
}
