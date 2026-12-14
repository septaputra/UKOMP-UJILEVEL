<?php

namespace App\Http\Middleware;

use App\Services\MobileAuthTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileAuthenticated
{
    public function __construct(private readonly MobileAuthTokenService $tokens)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/i', $token) !== 1) {
            return response()->json(['message' => 'Sesi tidak valid atau telah berakhir.'], 401);
        }

        $user = $this->tokens->resolve($token);

        if ($user === null) {
            return response()->json(['message' => 'Sesi tidak valid atau telah berakhir.'], 401);
        }

        $request->setUserResolver(static fn () => $user);
        $request->attributes->set('mobile_auth_token', $token);

        return $next($request);
    }
}
