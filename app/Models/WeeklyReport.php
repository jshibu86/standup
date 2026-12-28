<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Team; 
class WeeklyReport extends Model
{
   protected $guarded = [];

   public function team() { return $this->belongsTo(Team::class); }
}
