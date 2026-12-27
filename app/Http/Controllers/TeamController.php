<?php

namespace App\Http\Controllers;

use App\Models\DailyUpdate;
use App\Models\User;
use App\Ai\Agents\TeamAdvisor;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Enums\Lab;
use App\Models\Team;
class TeamController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasRole('lead'), 403);

        $updates = DailyUpdate::where('work_date', today()->toDateString())->get()->keyBy('user_id');

        $members = User::orderBy('name')->get()->sortByDesc(
            fn ($user) => count($updates->get($user->id)?->blockers ?? [])
        );

       $advice = Cache::get('team-advice:'.today()->toDateString());

       return view('team', compact('members', 'updates', 'advice'));
    }

    private function teamIds()
    {
        $ids = Team::where('lead_id', auth()->id())->pluck('id');
        abort_if($ids->isEmpty(), 403);

        return $ids;
    }

    public function suggest()
    {
        abort_unless(auth()->user()->hasRole('lead'), 403);

        $updates = DailyUpdate::where('work_date', today()->toDateString())->get();

        if ($updates->isEmpty()) {
            return back();
        }

        $names = User::pluck('name', 'id');
        $received = $updates->map(fn ($u) => [
            'name' => $names[$u->user_id],
            'done' => $u->done,
            'pending' => $u->pending,
            'blockers' => $u->blockers,
            'plan' => $u->plan,
            'scheduled' => $u->brief['scheduled'] ?? [],
        ]);

        $result = (new TeamAdvisor)->prompt(
            'Today: '.today()->format('l, d M Y')."\n".$received->toJson(),
            provider: Lab::Gemini,
            model: 'gemini-3.5-flash-lite',
            timeout: 90,
        );

        Cache::put('team-advice:'.today()->toDateString(), [
            'discuss' => $result['discuss'],
            'actions' => $result['actions'],
            'follow_up' => $result['follow_up'],
            'risks' => $result['risks'],
        ], now()->endOfDay());

        return back();
    }
}