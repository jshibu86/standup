<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\DailyUpdate;
use App\Models\User;
use Illuminate\Support\Facades\Http;
class SendAlert implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $updateId) {}

    public function handle(): void
    {
        $update = DailyUpdate::findOrFail($this->updateId);
        $user = User::findOrFail($update->user_id);

        if (! $user->phone) {
            return;
        }

        $text = fn (?array $items, int $max = 130) => \Illuminate\Support\Str::of(implode(' • ', $items ?? []))
            ->squish()->limit($max)->value() ?: 'Nothing';

        $values = [
            $user->name,
            \Illuminate\Support\Str::limit(implode(' ', $update->brief['summary'] ?? []) ?: 'Nothing', 200),
            $text($update->done),
            $text($update->brief['prepare'] ?? []),
            $text($update->brief['contact'] ?? []),
            $text($update->blockers),
        ];

        $config = config('services.whatsapp');

        Http::withToken($config['token'])
            ->post("https://graph.facebook.com/{$config['version']}/{$config['phone_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $user->phone,
                'type' => 'template',
                'template' => [
                    'name' => 'standup_brief',
                    'language' => ['code' => 'en'],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $values),
                    ]],
                ],
            ])->throw();
    }
}
