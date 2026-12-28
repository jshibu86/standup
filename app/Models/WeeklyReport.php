<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Team; 
class WeeklyReport extends Model
{
    protected $guarded = [];

    public function team() { return $this->belongsTo(Team::class); }
    public function sections(): array
    {
        $known = ['summary', 'completed', 'still pending', 'blockers', 'repeated blockers', 'next week'];
        $sections = [];
        $current = 'Summary';

        foreach (preg_split('/\R/', $this->content) as $line) {
            $line = trim($line);
            if ($line === '') continue;

            $heading = strtolower(rtrim(trim($line, '#* '), ':'));
            if (in_array($heading, $known)) {
                $current = ucfirst($heading);
                continue;
            }
            $sections[$current][] = preg_replace('/^[-*•]\s*/u', '', $line);
        }

        return $sections;
    }

    public function stats(): array
    {
        $start = \Carbon\Carbon::parse($this->week_start);
        $updates = DailyUpdate::whereIn('user_id', $this->team->members()->pluck('id'))
            ->whereBetween('work_date', [$start->toDateString(), $start->copy()->endOfWeek()->toDateString()])
            ->whereNotNull('confirmed_at')->get();

        return [
            'Updates' => $updates->count(),
            'Contributors' => $updates->unique('user_id')->count(),
            'Completed' => $updates->sum(fn ($u) => count($u->done)),
            'Blockers' => $updates->flatMap->blockers->unique()->count(),
        ];
    }
}
