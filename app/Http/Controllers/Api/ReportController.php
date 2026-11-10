<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'in:'.implode(',', PaymentOrder::STATUSES)],
            'payment_type' => ['nullable', 'exists:payment_types,code'],
            'student_id' => ['nullable', 'string', 'max:255'],
        ]);
        $base = PaymentOrder::query()->filter($filters);
        $revenue = (clone $base)->where('status', 'success')->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->pluck('total', 'currency')
            ->map(fn ($total) => (float) $total);
        $revenueStream = (clone $base)->where('status', 'success')->selectRaw('payment_type, currency, SUM(amount) as total')->groupBy('payment_type', 'currency')->get()
            ->each(fn ($stream) => $stream->total = (float) $stream->total);

        return response()->json([
            'total_orders' => (clone $base)->count(),
            'by_status' => (clone $base)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'revenue' => $revenue,
            'revenue_stream' => $revenueStream,
        ]);
    }

    public function student(Request $request): JsonResponse
    {
        $data = $request->validate(['student_id' => ['required', 'string'], 'per_page' => ['nullable', 'integer', 'between:1,100']]);

        return response()->json(
            PaymentOrder::where('student_id_hash', hash('sha256', $data['student_id']))->latest()->paginate($data['per_page'] ?? 15)
        );
    }
}
