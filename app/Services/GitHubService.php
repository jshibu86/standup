<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class GitHubService
{
    public function commits(User $user): array
    {
        $token = config('services.github.token');
        $repos = Team::find($user->team_id)?->repositories ?? [];

        if (! $token || ! $user->github_username) {
            return [];
        }

        $messages = [];

        foreach ($repos as $repo) {
            try {
                $commits = Http::withToken($token)->timeout(10)
                    ->get("https://api.github.com/repos/{$repo}/commits", [
                        'author' => $user->github_username,
                        'since' => today()->previousWeekday()->toIso8601String(),
                        'until' => now()->toIso8601String(),
                        'per_page' => 30,
                    ])->throw()->json();

                foreach ($commits as $commit) {
                    $title = strtok($commit['commit']['message'], "\n");
                    $messages[] = $repo.': '.mb_substr($title, 0, 150);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return array_slice($messages, 0, 30);
    }
}