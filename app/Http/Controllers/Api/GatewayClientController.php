<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GatewayClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GatewayClientController extends Controller
{
    public function index(): JsonResponse { return response()->json(GatewayClient::latest()->get()); }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);
        $credentials = GatewayClient::credentials();
        $client = GatewayClient::create(array_merge($data, $credentials));
        return response()->json(['client' => $client, 'api_key' => $credentials['api_key'], 'webhook_secret' => $credentials['webhook_secret']], 201);
    }

    public function update(Request $request, GatewayClient $gatewayClient): JsonResponse
    {
        $gatewayClient->update($this->validateData($request, $gatewayClient));
        return response()->json($gatewayClient->fresh());
    }

    public function rotate(GatewayClient $gatewayClient): JsonResponse
    {
        $credentials = GatewayClient::credentials();
        $gatewayClient->update($credentials);
        return response()->json(['client' => $gatewayClient->fresh(), 'api_key' => $credentials['api_key'], 'webhook_secret' => $credentials['webhook_secret']]);
    }

    private function validateData(Request $request, ?GatewayClient $client = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'alpha_dash', 'max:60', Rule::unique('gateway_clients')->ignore($client?->id)],
            'callback_url' => ['nullable', 'url:https', 'max:2048'],
            'success_url' => ['nullable', 'url:https', 'max:2048'],
            'cancel_url' => ['nullable', 'url:https', 'max:2048'],
            'allowed_ips' => ['nullable', 'array'], 'allowed_ips.*' => ['ip'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
