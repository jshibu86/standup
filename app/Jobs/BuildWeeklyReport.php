<?php

namespace App\Jobs;

use App\Ai\Agents\WeeklyReporter;
use App\Models\DailyUpdate;
use App\Models\Team;
use App\Models\WeeklyReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Laravel\Ai\Enums\Lab;

class BuildWeeklyReport implements ShouldQueue
{
    use Queueable;

    public $tries = 2;
    public $timeout = 80;

    public function __construct(public int $teamId) {}

    public function handle(): string
    {
        $team = Team::findOrFail($this->teamId);
        $week = today()->startOfWeek()->toDateString();
        $report = WeeklyReport::where('team_id', $team->id)->where('week_start', $week)->first();

        if ($report?->edited_at) {
            return 'This report was edited, so it was not replaced.';
        }

        $names = $team->members()->pluck('name', 'id');
        $updates = DailyUpdate::whereIn('user_id', $names->keys())
            ->whereBetween('work_date', [$week, today()->toDateString()])
            ->whereNotNull('confirmed_at')
            ->orderBy('work_date')->get();

        if ($updates->isEmpty()) {
            return 'No confirmed updates this week.';
        }

        $data = $updates->map(fn ($u) => [
            'name' => $names[$u->user_id],
            'date' => (string) $u->work_date,
            'done' => $u->done,
            'pending' => $u->pending,
            'blockers' => $u->blockers,
        ]);

        $content = (string) (new WeeklyReporter)->prompt(
            $data->toJson(), provider: Lab::Gemini, model: 'gemini-3.5-flash-lite', timeout: 60
        );

        WeeklyReport::updateOrCreate(
            ['team_id' => $team->id, 'week_start' => $week],
            ['content' => $content]
        );

        return 'Report created.';
    }
}