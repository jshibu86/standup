<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActionItem extends Model
{
   protected $guarded = [];
   protected $casts = ['due_date' => 'date', 'done_at' => 'datetime'];
}
