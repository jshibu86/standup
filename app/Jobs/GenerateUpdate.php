<?php

namespace App\Jobs;

use App\Ai\Agents\UpdateSummarizer;
use App\Models\DailyUpdate;
use App\Models\GoogleAccount;
use App\Services\GmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Laravel\Ai\Enums\Lab;
use App\Jobs\SendAlert;
class GenerateUpdate implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $backoff = 60;
    public $timeout = 80;

    public function __construct(public int $userId, public bool $replaceDraft = false) {}

    public function handle(GmailService $gmail): string
    {
        $today = today()->toDateString();
        $existing = DailyUpdate::where('user_id', $this->userId)->where('work_date', $today)->first();

        if ($existing && ($existing->confirmed_at || ! $this->replaceDraft)) {
            return 'An update already exists, so it was not replaced.';
        }

        $account = GoogleAccount::where('user_id', $this->userId)->firstOrFail();
        $mails = $gmail->fetch($account, 'in:sent subject:"work update" newer_than:3d');

        if (empty($mails)) {
            return 'No work update mail found.';
        }

        $previous = DailyUpdate::where('user_id', $this->userId)
            ->where('work_date', '<', $today)->latest('work_date')->first();

        $commits = app(\App\Services\GitHubService::class)
            ->commits(\App\Models\User::findOrFail($this->userId));

        $prompt = 'Today: '.today()->format('l, d M Y')
            ."\nMail sent: ".$mails[0]['date']
            ."\nCarried over: ".implode('; ', $previous?->pending ?? [])
            ."\nCommits: ".implode('; ', $commits)
            ."\n\nMail:\n".$mails[0]['body'];

        $models = ['gemini-3.5-flash-lite', 'gemini-3.5-flash'];

        foreach ($models as $model) {
            try {
                $result = (new UpdateSummarizer)->prompt(
                    $prompt, provider: Lab::Gemini, model: $model, timeout: 35,
                );
                break;
            } catch (\Laravel\Ai\Exceptions\ProviderOverloadedException
                | \Laravel\Ai\Exceptions\ProviderConnectionException $e) {
                if ($model === end($models)) {
                    throw $e;
                }
            }
        }

        $update = DailyUpdate::updateOrCreate(
            ['user_id' => $this->userId, 'work_date' => $today],
            [
                'done' => $result['done'],
                'pending' => $result['pending'],
                'blockers' => $result['blockers'],
                'plan' => $result['plan'],
                'brief' => [
                    'speak' => $result['speak'],
                    'prepare' => $result['prepare'],
                    'scheduled' => $result['scheduled'],
                    'contact' => $result['contact'],
                    'summary' => $result['summary'],
                ],
            ]
        );

        if (! $this->replaceDraft) {
            SendAlert::dispatch($update->id);
        }

        return 'Summary created. Please check it.';
    }
}