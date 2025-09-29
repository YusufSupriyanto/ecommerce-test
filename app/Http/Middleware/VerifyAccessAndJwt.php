<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class VerifyAccessAndJwt
{
    public function handle(Request $request, Closure $next)
    {
        // 1️⃣ cek access key
        $key = $request->header('X-ACCESS-KEY') ?? $request->header('x-ACCESS-key');
        if (!$key || trim($key) !== trim(env('API_ACCESS_KEY'))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - invalid access key',
                'data' => null
            ], 401);
        }

        // 2️⃣ cek JWT token
        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - invalid or expired token',
                'data' => null
            ], 401);
        }

        // 3️⃣ lanjut request
        return $next($request);
    }
}
