<?php

namespace App\Http\Controllers;

use App\Ai\Agents\UpdateSummarizer;
use App\Models\DailyUpdate;
use App\Models\GoogleAccount;
use App\Services\GmailService;
use Illuminate\Http\Request;
use Laravel\Ai\Enums\Lab;
use App\Models\Blocker;

class UpdateController extends Controller
{
    private const FIELDS = ['done', 'pending', 'blockers', 'plan'];

    public function show()
    {
        return view('my-update', ['update' => $this->today(), 'fields' => self::FIELDS]);
    }

    // public function generate(GmailService $gmail)
    // {
    //     if ($this->today()?->confirmed_at) {
    //         return back()->with('status', 'Already confirmed, so it was not replaced.');
    //     }

    //     $account = GoogleAccount::where('user_id', auth()->id())->firstOrFail();
    //     $mails = $gmail->fetch($account, 'in:sent subject:"work update" newer_than:3d');

    //     if (empty($mails)) {
    //         return back()->with('status', 'No work update mail found.');
    //     }

    //     $previous = DailyUpdate::where('user_id', auth()->id())
    //         ->where('work_date', '<', today()->toDateString())
    //         ->latest('work_date')
    //         ->first();

    //     $prompt = 'Today: '.today()->format('l, d M Y')
    //         ."\nMail sent: ".$mails[0]['date']
    //         ."\nCarried over: ".implode('; ', $previous?->pending ?? [])
    //         ."\n\nMail:\n".$mails[0]['body'];

    //     $result = (new UpdateSummarizer)->prompt(
    //         $prompt,
    //         provider: Lab::Gemini,
    //         model: 'gemini-3.5-flash-lite',
    //         timeout: 90,
    //     );

    //     $data = collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $result[$f]])->all();
    //     $data['brief'] = [
    //         'speak' => $result['speak'],
    //         'prepare' => $result['prepare'],
    //         'scheduled' => $result['scheduled'],
    //     ];

    //     DailyUpdate::updateOrCreate(
    //         ['user_id' => auth()->id(), 'work_date' => today()->toDateString()],
    //         $data
    //     );

    //     return back()->with('status', 'Summary created. Please check it.');
    // }
    public function generate(GmailService $gmail)
    {
        $job = new \App\Jobs\GenerateUpdate(auth()->id(), replaceDraft: true);

        try {
            $message = $job->handle($gmail);
        } catch (\Laravel\Ai\Exceptions\ProviderOverloadedException
            | \Laravel\Ai\Exceptions\ProviderConnectionException $e) {
            report($e);
            $message = 'The AI service is busy. Please try again in a few minutes.';
        }

        return back()->with('status', $message);
    }

    public function confirm(Request $request)
    {
        $update = $this->today();
        abort_unless($update, 404);

        $data = $request->validate(array_fill_keys(self::FIELDS, 'nullable|string|max:5000'));

        foreach (self::FIELDS as $field) {
            $update->$field = array_values(array_filter(
                array_map('trim', explode("\n", $data[$field] ?? '')), 'strlen'
            ));
        }

        $update->confirmed_at = now();
        $update->save();
        foreach ($update->blockers as $text) {
            Blocker::where('user_id', $update->user_id)
                ->where('text', $text)
                ->where('status', '!=', 'resolved')
                ->firstOr(fn () => Blocker::create(['user_id' => $update->user_id, 'text' => $text]));
        }
        return back()->with('status', 'Update confirmed.');
    }

    private function today(): ?DailyUpdate
    {
        return DailyUpdate::where('user_id', auth()->id())
            ->where('work_date', today()->toDateString())
            ->first();
    }
}