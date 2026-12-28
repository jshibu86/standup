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

    public function activity(User $user): \Illuminate\Support\Collection
    {
        $team = Team::find($user->team_id);
        $token = config('services.github.token');

        if (! $token || ! $team || ! $user->github_username) {
            return collect();
        }

        $key = 'github-activity:'.$team->id.':'.md5(json_encode($team->repositories));
        $all = \Illuminate\Support\Facades\Cache::get($key);

        if ($all === null) {
            $all = [];
            $failed = false;

            foreach ($team->repositories ?? [] as $repo) {
                try {
                    $commits = Http::withToken($token)->timeout(10)
                        ->get("https://api.github.com/repos/{$repo}/commits", [
                            'since' => today()->subDays(13)->toIso8601String(),
                            'per_page' => 100,
                        ])->throw()->json();

                    foreach ($commits as $c) {
                        $all[] = [
                            'author' => strtolower($c['author']['login'] ?? ''),
                            'repo' => $repo,
                            'title' => mb_substr(strtok($c['commit']['message'], "\n"), 0, 150),
                            'at' => $c['commit']['committer']['date'],
                            'url' => $c['html_url'],
                        ];
                    }
                } catch (\Throwable $e) {
                    report($e);
                    $failed = true;
                }
            }

            if (! $failed) {
                \Illuminate\Support\Facades\Cache::put($key, $all, now()->addMinutes(10));
            }
        }

        return collect($all)
            ->where('author', strtolower($user->github_username))
            ->map(fn ($c) => [...$c, 'at' => \Carbon\Carbon::parse($c['at'])->setTimezone(config('app.timezone'))])
            ->sortByDesc('at')->values();
    }
}