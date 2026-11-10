<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentType extends Model
{
    protected $fillable = ['code', 'name', 'name_km', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
