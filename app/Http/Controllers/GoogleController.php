<?php

namespace App\Http\Controllers;

use App\Models\GoogleAccount;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    private const GMAIL = 'https://www.googleapis.com/auth/gmail.readonly';

    public function redirect()
    {
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function connect()
    {
        return Socialite::driver('google')
            ->scopes([self::GMAIL])
            ->with(['access_type' => 'offline', 'prompt' => 'consent', 'login_hint' => auth()->user()->email])
            ->redirect();
    }

    public function callback()
    {
        $google = Socialite::driver('google')->user();
        abort_unless(Str::endsWith($google->getEmail(), '@'.config('services.google.domain')), 403);

        $user = User::firstOrCreate(
            ['email' => $google->getEmail()],
            ['name' => $google->getName(), 'password' => Str::random(40)]
        );

        Auth::login($user, true);
        request()->session()->regenerate();

        if (in_array(self::GMAIL, $google->approvedScopes ?? [])) {
            $data = ['access_token' => $google->token, 'expires_at' => now()->addSeconds($google->expiresIn)];

            if ($google->refreshToken) {
                $data['refresh_token'] = $google->refreshToken;
            }

            GoogleAccount::updateOrCreate(['user_id' => $user->id], $data);
        }

        $connected = GoogleAccount::where('user_id', $user->id)->whereNotNull('refresh_token')->exists();

        return redirect($connected ? '/dashboard' : '/connect');
    }
}