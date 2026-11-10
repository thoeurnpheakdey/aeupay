<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(PaymentType::query()
            ->when($request->boolean('active_only'), fn ($query) => $query->where('is_active', true))
            ->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:50', 'unique:payment_types,code'],
            'name' => ['required', 'string', 'max:255'],
            'name_km' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json(PaymentType::create($data), 201);
    }

    public function update(Request $request, PaymentType $paymentType): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'alpha_dash', 'max:50', Rule::unique('payment_types', 'code')->ignore($paymentType)],
            'name' => ['sometimes', 'string', 'max:255'],
            'name_km' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $paymentType->update($data);

        return response()->json($paymentType->fresh());
    }
}
