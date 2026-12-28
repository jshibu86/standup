<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    public static function values(): array
    {
        return \Illuminate\Support\Facades\Cache::rememberForever(
            'site-settings', fn () => static::pluck('value', 'key')->all()
        );
    }
}
