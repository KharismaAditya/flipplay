<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticate
{
    public function __construct(private readonly JwtService $jwt) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $payload = $token ? $this->jwt->verify($token) : null;
        if (! $payload) {
            return response()->json(['message' => 'Unauthorized: token tidak valid atau tidak ada'], 401);
        }

        $user = User::find($payload['sub']);
        if (! $user) {
            return response()->json(['message' => 'Unauthorized: user tidak ditemukan'], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
