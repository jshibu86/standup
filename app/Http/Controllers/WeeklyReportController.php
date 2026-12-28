<?php

namespace App\Http\Controllers;

use App\Jobs\BuildWeeklyReport;
use App\Models\Team;
use App\Models\WeeklyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class WeeklyReportController extends Controller
{
    private function allow(Team $team): void
    {
        abort_unless($team->lead_id === auth()->id(), 403);
    }

    public function index()
    {
        $teams = Team::where('lead_id', auth()->id())->get();
        abort_if($teams->isEmpty(), 403);

        $reports = WeeklyReport::with('team')->whereIn('team_id', $teams->pluck('id'))
            ->latest('week_start')->limit(12)->get();

        return view('weekly-report', compact('teams', 'reports'));
    }

    public function generate(Team $team)
    {
        $this->allow($team);

        return back()->with('status', (new BuildWeeklyReport($team->id))->handle());
    }

    public function update(Request $request, WeeklyReport $report)
    {
        $this->allow($report->team);
        $data = $request->validate(['content' => 'required|string|max:10000']);
        $report->update($data + ['edited_at' => now()]);

        return back()->with('status', 'Report saved.');
    }

    public function pdf(WeeklyReport $report)
    {
        $this->allow($report->team);

        return Pdf::loadView('weekly-report-pdf', compact('report'))
            ->download('weekly-report-'.$report->id.'.pdf');
    }
}