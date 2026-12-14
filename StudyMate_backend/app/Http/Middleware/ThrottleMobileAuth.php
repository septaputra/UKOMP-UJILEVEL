<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ThrottleMobileAuth
{
    public function handle(Request $request, Closure $next, int $maxAttempts = 5, int $decaySeconds = 60): Response
    {
        $route = $request->route();
        $routeKey = $route?->uri() ?? $request->path();
        $key = 'studymate:auth:rate:'.hash('sha256', $request->ip().'|'.$routeKey);
        $limiter = new RateLimiter(Cache::store('database'));

        if ($limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $limiter->availableIn($key);

            return response()->json([
                'message' => 'Terlalu banyak percobaan. Coba lagi nanti.',
                'retry_after_seconds' => $retryAfter,
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        $limiter->hit($key, $decaySeconds);

        return $next($request);
    }
}
