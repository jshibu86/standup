<?php

namespace App\Http\Controllers;

use App\Models\GoogleAccount;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
            ->scopes(['https://www.googleapis.com/auth/gmail.readonly'])
            ->with(['access_type' => 'offline', 'prompt' => 'consent'])
            ->redirect();
    }

    public function callback()
    {
        $google = Socialite::driver('google')->user();

        abort_unless(
            Str::endsWith($google->getEmail(), '@'.config('services.google.domain')),
            403
        );

        $user = User::firstOrCreate(
            ['email' => $google->getEmail()],
            ['name' => $google->getName(), 'password' => Str::random(40)]
        );

        $data = [
            'access_token' => $google->token,
            'expires_at' => now()->addSeconds($google->expiresIn),
        ];

        if ($google->refreshToken) {
            $data['refresh_token'] = $google->refreshToken;
        }

        GoogleAccount::updateOrCreate(['user_id' => $user->id], $data);

        Auth::login($user);
        request()->session()->regenerate();

        return redirect('/dashboard');
    }
}