<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GatewayClient extends Model
{
    protected $fillable = ['name', 'code', 'api_key_hash', 'api_key_prefix', 'webhook_secret', 'callback_url', 'success_url', 'cancel_url', 'allowed_ips', 'is_active'];
    protected $hidden = ['api_key_hash', 'webhook_secret'];
    protected $casts = ['webhook_secret' => 'encrypted', 'allowed_ips' => 'array', 'is_active' => 'boolean'];

    public static function credentials(): array
    {
        $apiKey = 'aeu_'.Str::random(48);
        return ['api_key' => $apiKey, 'api_key_hash' => hash('sha256', $apiKey), 'api_key_prefix' => substr($apiKey, 0, 12), 'webhook_secret' => Str::random(64)];
    }

    public function paymentOrders() { return $this->hasMany(PaymentOrder::class); }
}
