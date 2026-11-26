<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PaymentOrder extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES = ['leave_request', 'parking'];

    public const STATUSES = ['draft', 'pending', 'expired', 'cancelled', 'success'];

    protected $attributes = [
        'currency' => 'USD',
        'status' => 'draft',
    ];

    protected $fillable = [
        'gateway_client_id', 'external_order_id', 'checkout_token_hash', 'checkout_access_token', 'callback_url', 'success_url', 'cancel_url',
        'student_id', 'payment_type', 'amount', 'currency', 'status', 'description',
        'khqr_text', 'qr_photo_url', 'qr_code_url', 'payment_url', 'provider_reference', 'provider_token',
        'expires_at', 'paid_at', 'metadata', 'created_by',
    ];

    protected $hidden = ['student_id_hash', 'provider_token', 'checkout_token_hash', 'checkout_access_token'];

    protected $casts = [
        'student_id' => 'encrypted',
        'checkout_access_token' => 'encrypted',
        'provider_token' => 'encrypted',
        'amount' => 'decimal:2',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (PaymentOrder $order) {
            $order->payment_order_id ??= (string) Str::uuid();
        });

        static::saving(function (PaymentOrder $order) {
            if ($order->isDirty('student_id')) {
                $order->student_id_hash = hash('sha256', (string) $order->student_id);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'payment_order_id';
    }

    public function gatewayClient() { return $this->belongsTo(GatewayClient::class); }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, $value) {
                $q->where(function (Builder $search) use ($value) {
                    $search->where('payment_order_id', 'like', "%{$value}%")
                        ->orWhere('provider_reference', 'like', "%{$value}%")
                        ->orWhere('description', 'like', "%{$value}%");
                });
            })
            ->when($filters['student_id'] ?? null, fn (Builder $q, $value) => $q->where('student_id_hash', hash('sha256', $value)))
            ->when($filters['status'] ?? null, fn (Builder $q, $value) => $q->where('status', $value))
            ->when($filters['payment_type'] ?? null, fn (Builder $q, $value) => $q->where('payment_type', $value))
            ->when($filters['from'] ?? null, fn (Builder $q, $value) => $q->whereDate('created_at', '>=', $value))
            ->when($filters['to'] ?? null, fn (Builder $q, $value) => $q->whereDate('created_at', '<=', $value));
    }
}
