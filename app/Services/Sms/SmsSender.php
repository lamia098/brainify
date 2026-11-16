<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Sends the sign-in code by SMS. Driver from BRAINIFY_SMS_DRIVER:
 *   log      -> writes the code to storage/logs/laravel.log (local testing)
 *   twilio   -> Twilio Messages API
 *   unifonic -> Unifonic (common in Saudi Arabia)
 */
class SmsSender
{
    public function send(string $to, string $text): void
    {
        $cfg = config('brainify.sms');

        match ($cfg['driver']) {
            'twilio' => $this->twilio($to, $text, $cfg['twilio']),
            'unifonic' => $this->unifonic($to, $text, $cfg['unifonic']),
            default => Log::info("[Brainify SMS] to {$to}: {$text}"),
        };
    }

    private function twilio(string $to, string $text, array $c): void
    {
        $res = Http::asForm()->withBasicAuth($c['sid'], $c['token'])->timeout(15)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$c['sid']}/Messages.json", [
                'From' => $c['from'], 'To' => $to, 'Body' => $text,
            ]);
        if ($res->failed()) {
            throw new RuntimeException('Twilio: '.$res->json('message', $res->status()));
        }
    }

    private function unifonic(string $to, string $text, array $c): void
    {
        $res = Http::asForm()->timeout(15)->post('https://el.cloud.unifonic.com/rest/SMS/messages', [
            'AppSid' => $c['app_sid'], 'SenderID' => $c['sender'], 'Recipient' => ltrim($to, '+'), 'Body' => $text,
        ]);
        if ($res->failed() || $res->json('success') === false) {
            throw new RuntimeException('Unifonic: '.$res->json('message', $res->status()));
        }
    }
}
