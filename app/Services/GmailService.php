<?php

namespace App\Services;

use App\Models\GoogleAccount;
use Google\Client;
use Google\Service\Gmail;

class GmailService
{
    public function fetch(GoogleAccount $account, string $query): array
    {
        $client = new Client();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));

        if ($account->expires_at->copy()->subMinute()->isPast()) {
            $token = $client->fetchAccessTokenWithRefreshToken($account->refresh_token);
            if (isset($token['error'])) {
                $account->update(['refresh_token' => null]);
                abort(401, 'Please log out, log in again and reconnect Gmail.');
            }

            $account->update([
                'access_token' => $token['access_token'],
                'expires_at' => now()->addSeconds($token['expires_in']),
            ]);
        }

        $client->setAccessToken($account->access_token);
        $gmail = new Gmail($client);
        $mails = [];

        foreach ($gmail->users_messages->listUsersMessages('me', ['q' => $query, 'maxResults' => 10])->getMessages() as $ref) {
            $message = $gmail->users_messages->get('me', $ref->getId(), ['format' => 'full']);
            $headers = collect($message->getPayload()->getHeaders())->pluck('value', 'name');

            $mails[] = [
                'id' => $message->getId(),
                'subject' => $headers->get('Subject'),
                'date' => $headers->get('Date'),
                'body' => $this->body($message->getPayload(), 'text/plain')
                    ?: strip_tags($this->body($message->getPayload(), 'text/html')),
            ];
        }

        return $mails;
    }

    private function body($part, string $mime): string
    {
        if ($part->getMimeType() === $mime && $part->getBody()->getData()) {
            return base64_decode(strtr($part->getBody()->getData(), '-_', '+/'));
        }

        foreach ($part->getParts() as $child) {
            if ($text = $this->body($child, $mime)) {
                return $text;
            }
        }

        return '';
    }
}