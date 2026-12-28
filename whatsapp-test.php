<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$body = json_encode(['entry' => [['changes' => [['value' => ['messages' => [
    ['from' => '918682081644', 'text' => ['body' => 'OK']],
]]]]]]]);

$response = Illuminate\Support\Facades\Http::withHeaders([
    'X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $body, config('services.whatsapp.app_secret')),
])->withBody($body, 'application/json')->post('http://localhost:8000/webhooks/whatsapp');

echo $response->status(), PHP_EOL;