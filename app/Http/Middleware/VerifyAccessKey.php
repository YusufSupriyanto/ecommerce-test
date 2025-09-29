<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAccessKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-ACCESS-KEY') ?? $request->header('x-access-key');

        if (!$key || trim($key) !== trim(env('API_ACCESS_KEY'))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - invalid access key',
                'data' => null
            ], 401);
        }

        return $next($request);
    }
}
