<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GatewaySetting extends Model
{
    protected $fillable = ['key', 'value', 'is_secret'];

    protected $casts = ['value' => 'encrypted', 'is_secret' => 'boolean'];
}
