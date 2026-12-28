<?php

namespace App\Http\Controllers;

use App\Models\Blocker;
use Illuminate\Http\Request;

class BlockerController extends Controller
{
    public function update(Request $request, Blocker $blocker)
    {
        $data = $request->validate(['status' => 'required|in:open,progress,resolved']);

        abort_unless(
            auth()->user()->visibleUserIds()->contains($blocker->user_id)
                || $blocker->owner_id === auth()->id(),
            403
        );

        $blocker->update($data + [
            'resolved_at' => $data['status'] === 'resolved' ? now() : null,
        ]);

        return back()->with('status', 'Blocker updated.');
    }
}