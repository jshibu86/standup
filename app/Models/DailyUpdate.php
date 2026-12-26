<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyUpdate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'done' => 'array',
        'pending' => 'array',
        'blockers' => 'array',
        'plan' => 'array',
        'confirmed_at' => 'datetime',
        'brief' => 'array',
    ];
}
