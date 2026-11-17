<?php

namespace App\Http\Middleware;

use App\Models\GatewayClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateGatewayClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('X-API-Key');
        $client = $key === '' ? null : GatewayClient::where('api_key_hash', hash('sha256', $key))->where('is_active', true)->first();
        abort_unless($client, 401, 'Invalid API key.');
        if ($client->allowed_ips) abort_unless(in_array($request->ip(), $client->allowed_ips, true), 403, 'IP address is not allowed.');
        $request->attributes->set('gateway_client', $client);
        return $next($request);
    }
}
