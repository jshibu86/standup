<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    protected $guarded = [];
    protected $casts = ['repositories' => 'array'];
    
    public function members() { return $this->hasMany(User::class); }
    public function lead() { return $this->belongsTo(User::class, 'lead_id'); }
}
