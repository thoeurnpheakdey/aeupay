<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateJwt
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            throw new AuthenticationException('Bearer token is required.');
        }

        $payload = app(JwtService::class)->decode($token);
        $user = User::find($payload['sub']);
        if (! $user) {
            throw new AuthenticationException('User no longer exists.');
        }

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('jwt', $payload);

        return $next($request);
    }
}
