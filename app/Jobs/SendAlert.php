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

        $config = config('services.whatsapp');
        $values = [$user->name, count($update->done), count($update->pending), count($update->blockers)];

        Http::withToken($config['token'])
            ->post("https://graph.facebook.com/{$config['version']}/{$config['phone_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $user->phone,
                'type' => 'template',
                'template' => [
                    'name' => 'standup_ready',
                    'language' => ['code' => 'en'],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $values),
                    ]],
                ],
            ])->throw();
    }
}
