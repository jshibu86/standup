<?php

namespace App\Http\Controllers;

use App\Models\ActionItem;
use App\Models\DailyUpdate;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;

class MeetingController extends Controller
{
    private function members()
    {
        $teamIds = Team::where('lead_id', auth()->id())->pluck('id');
        abort_if($teamIds->isEmpty(), 403);

        return User::whereIn('team_id', $teamIds)->orderBy('name')->get();
    }

    public function index()
    {
        $members = $this->members();
        $ids = $members->pluck('id');

        $updates = DailyUpdate::whereIn('user_id', $ids)
            ->where('work_date', today()->toDateString())->get()->keyBy('user_id');
        $items = ActionItem::whereIn('user_id', $ids)->whereNull('done_at')->get()->groupBy('user_id');

        $members = $members->sortByDesc(fn ($m) => count($updates->get($m->id)?->blockers ?? []))->values();

        return view('meeting', compact('members', 'updates', 'items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer',
            'text' => 'required|string|max:500',
            'due_date' => 'nullable|date',
        ]);
        abort_unless($this->members()->contains('id', (int) $data['user_id']), 403);

        return ActionItem::create($data);
    }

    public function done(ActionItem $item)
    {
        abort_unless(auth()->user()->visibleUserIds()->contains($item->user_id), 403);
        $item->update(['done_at' => now()]);

        return back()->with('status', 'Action item completed.');
    }
}