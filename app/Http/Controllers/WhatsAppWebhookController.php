<?php

namespace App\Http\Controllers;

use App\Models\DailyUpdate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $token = (string) config('services.whatsapp.verify_token');
        abort_unless($token !== '' && hash_equals($token, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'))->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request)
    {
        $secret = (string) config('services.whatsapp.app_secret');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        abort_unless($secret !== '' && hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), 403);

        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['messages'] ?? [] as $message) {
                    $this->handle($message);
                }
            }
        }

        return response()->noContent();
    }

    private function handle(array $message): void
    {
        $user = User::where('phone', $message['from'] ?? '')->first();

        if (! $user) {
            return;
        }

        $reply = $message['button']['text'] ?? $message['text']['body'] ?? '';

        if (strtoupper(trim($reply)) !== 'OK') {
            $this->reply($user, "Reply OK to confirm today's update, or open StandUp to edit it.");
            return;
        }

        $update = DailyUpdate::where('user_id', $user->id)
            ->where('work_date', today()->toDateString())->first();

        if (! $update) {
            $this->reply($user, 'There is no update for today yet.');
            return;
        }

        if (! $update->confirmed_at) {
            $update->update(['confirmed_at' => now()]);

            if (class_exists(\App\Models\Blocker::class)) {
                foreach ($update->blockers as $text) {
                    \App\Models\Blocker::where('user_id', $user->id)->where('text', $text)
                        ->where('status', '!=', 'resolved')
                        ->firstOr(fn () => \App\Models\Blocker::create(['user_id' => $user->id, 'text' => $text]));
                }
            }
        }

        $this->reply($user, "Thank you. Today's update is confirmed.");
    }

    private function reply(User $user, string $text): void
    {
        $config = config('services.whatsapp');

        try {
            Http::withToken($config['token'])->timeout(10)
                ->post("https://graph.facebook.com/{$config['version']}/{$config['phone_id']}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $user->phone,
                    'type' => 'text',
                    'text' => ['body' => $text],
                ])->throw();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}