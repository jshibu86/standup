<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    private function guard(): void
    {
        abort_unless(auth()->user()->hasRole('admin'), 403);
    }

    public function index()
    {
        $this->guard();

        return view('admin', ['teams' => Team::with('members', 'lead')->orderBy('name')->get()]);
    }

    public function storeTeam(Request $request)
    {
        $this->guard();
        Team::create($request->validate(['name' => 'required|string|max:100|unique:teams,name']));

        return back()->with('status', 'Team created.');
    }

    public function addMember(Request $request, Team $team)
    {
        $this->guard();
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email']);

        $user = User::firstOrCreate(
            ['email' => strtolower($data['email'])],
            ['name' => $data['name'], 'password' => Str::random(40)]
        );

        if ($user->team_id !== $team->id) {
            Team::where('lead_id', $user->id)->update(['lead_id' => null]);
        }
        User::whereKey($user->id)->update(['team_id' => $team->id]);

        return back()->with('status', 'Member added.');
    }

    public function setLead(Request $request, Team $team)
    {
        $this->guard();
        $data = $request->validate(['lead_id' => 'required|integer']);
        abort_unless($team->members()->whereKey($data['lead_id'])->exists(), 422);
        $team->update($data);

        return back()->with('status', 'Team lead assigned.');
    }

    public function removeMember(Team $team, User $user)
    {
        $this->guard();
        abort_unless($user->team_id === $team->id, 404);
        User::whereKey($user->id)->update(['team_id' => null]);

        if ($team->lead_id === $user->id) {
            $team->update(['lead_id' => null]);
        }

        return back()->with('status', 'Member removed.');
    }

    public function repositories(Request $request, Team $team)
    {
        $this->guard();
        $repos = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('repositories')))));

        foreach ($repos as $repo) {
            abort_unless(preg_match('#^[\w.-]+/[\w.-]+$#', $repo), 422, 'Use the owner/repository format.');
        }
        $team->update(['repositories' => $repos]);

        return back()->with('status', 'Repositories saved.');
    }

    public function githubUsername(Request $request, User $user)
    {
        $this->guard();
        $data = $request->validate(['github_username' => 'nullable|alpha_dash|max:39']);
        User::whereKey($user->id)->update($data);

        return back()->with('status', 'GitHub username saved.');
    }
}