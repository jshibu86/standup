<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class SettingController extends Controller
{
    public function edit()
    {
        abort_unless(auth()->user()->hasRole('admin'), 403);

        return view('settings');
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()->hasRole('admin'), 403);

        $request->validate([
            'site_name' => 'required|string|max:50',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:1024',
            'favicon' => 'nullable|mimes:png,ico|max:512',
        ]);

        Setting::updateOrCreate(['key' => 'site_name'], ['value' => $request->site_name]);

        foreach (['logo', 'favicon'] as $key) {
            if (! $request->hasFile($key)) {
                continue;
            }

            $old = Setting::where('key', $key)->value('value');
            $file = $request->file($key);
            $name = $key.'-'.time().'.'.$file->extension();
            $file->move(public_path('uploads'), $name);
            Setting::updateOrCreate(['key' => $key], ['value' => 'uploads/'.$name]);

            if ($old) {
                File::delete(public_path($old));
            }
        }

        Cache::forget('site-settings');

        return back()->with('status', 'Settings saved.');
    }
}