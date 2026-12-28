<?php

namespace App\Http\Controllers;

use App\Ai\Agents\StandupAssistant;
use App\Models\DailyUpdate;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Ai\Enums\Lab;

class AskController extends Controller
{
    public function index()
    {
        return view('ask');
    }

    public function ask(Request $request)
    {
        $data = $request->validate(['question' => 'required|string|max:300']);

        $ids = auth()->user()->visibleUserIds();
        $names = User::whereIn('id', $ids)->pluck('name', 'id');

        $rows = DailyUpdate::whereIn('user_id', $ids)
            ->where('work_date', '>=', today()->subDays(14)->toDateString())
            ->orderBy('work_date')->get()
            ->map(fn ($u) => [
                'name' => $names[$u->user_id],
                'date' => (string) $u->work_date,
                'done' => $u->done,
                'pending' => $u->pending,
                'blockers' => $u->blockers,
                'plan' => $u->plan,
            ]);

        $answer = $rows->isEmpty()
            ? 'There are no updates in the last 14 days.'
            : (string) (new StandupAssistant)->prompt(
                'Today: '.today()->toDateString()
                    ."\nQuestion: {$data['question']}\nUpdates: ".$rows->toJson(),
                provider: Lab::Gemini,
                model: 'gemini-3.5-flash-lite',
                timeout: 60,
            );

        return back()->with(['question' => $data['question'], 'answer' => $answer]);
    }
}