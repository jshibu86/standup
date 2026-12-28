<?php

namespace App\Http\Controllers;

use App\Models\Blocker;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;

class BlockerController extends Controller
{
    private function leadOf()
    {
        return User::whereIn('team_id', Team::where('lead_id', auth()->id())->pluck('id'))->pluck('id');
    }

    public function index()
    {
        $ids = auth()->user()->visibleUserIds();

        $blockers = Blocker::with('user')
            ->where(fn ($q) => $q->whereIn('user_id', $ids)->orWhere('owner_id', auth()->id()))
            ->where(fn ($q) => $q->where('status', '!=', 'resolved')->orWhere('resolved_at', '>=', now()->subDays(14)))
            ->latest()->get();

        return view('blockers', [
            'blockers' => $blockers,
            'leadOf' => $this->leadOf(),
            'people' => User::whereIn('id', $ids)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Blocker $blocker)
    {
        $isLead = $this->leadOf()->contains($blocker->user_id);

        abort_unless(
            $isLead || $blocker->user_id === auth()->id() || $blocker->owner_id === auth()->id(),
            403
        );

        $data = $request->validate([
            'status' => 'sometimes|required|in:open,progress,resolved',
            'owner_id' => 'sometimes|nullable|integer',
            'due_date' => 'sometimes|nullable|date',
        ]);

        if (array_key_exists('owner_id', $data) || array_key_exists('due_date', $data)) {
            abort_unless($isLead, 403);
            abort_if(! empty($data['owner_id'])
                && ! auth()->user()->visibleUserIds()->contains((int) $data['owner_id']), 422);
        }

        if (isset($data['status'])) {
            $data['resolved_at'] = $data['status'] === 'resolved' ? now() : null;
        }

        $blocker->update($data);

        return $request->expectsJson() ? $blocker : back()->with('status', 'Blocker updated.');
    }

    public function destroy(Blocker $blocker)
    {
        abort_unless($this->leadOf()->contains($blocker->user_id), 403);
        $blocker->delete();

        return back()->with('status', 'Blocker deleted.');
    }
}