<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blocker extends Model
{
    protected $guarded = [];
    protected $casts = ['due_date' => 'date', 'resolved_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    public function isOverdue(): bool
    {
        return $this->status !== 'resolved' && $this->due_date?->lt(today());
    }

    public static function syncFrom(DailyUpdate $update): void
    {
        foreach ($update->blockers as $text) {
            $text = mb_substr($text, 0, 500);

            static::where('user_id', $update->user_id)->where('text', $text)
                ->where('status', '!=', 'resolved')
                ->firstOr(fn () => static::create(['user_id' => $update->user_id, 'text' => $text]));
        }
    }
}