<?php

namespace App\Http\Requests;

use App\Models\PaymentOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'student_id' => [$required, 'string', 'max:255'],
            'payment_type' => [$required, Rule::exists('payment_types', 'code')->where('is_active', true)],
            'amount' => [$required, 'numeric', 'gt:0'],
            'currency' => ['sometimes', Rule::in(['USD', 'KHR'])],
            'status' => ['sometimes', Rule::in(PaymentOrder::STATUSES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'khqr_text' => ['nullable', 'string'],
            'qr_photo_url' => ['nullable', 'url', 'max:2048'],
            'qr_code_url' => ['nullable', 'url', 'max:2048'],
            'payment_url' => ['nullable', 'url', 'max:2048'],
            'provider_reference' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
