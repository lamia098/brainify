<?php

namespace App\Services;

use App\Models\XAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * X API v2: OAuth 2.0 Authorization Code with PKCE, chunked media upload
 * (initialize → append → finalize → status) and POST /2/tweets.
 * Docs: docs.x.com/x-api/media/quickstart/media-upload-chunked
 */
class X
{
    private const AUTH_URL = 'https://x.com/i/oauth2/authorize';
    private const API = 'https://api.x.com';
    private const CHUNK = 4 * 1048576;          // X recommends ≤ 5 MB per APPEND

    // ---------------------------------------------------------------- OAuth 2.0 + PKCE

    public function authorizeUrl(string $state, string $verifier): string
    {
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return self::AUTH_URL.'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('brainify.x.client_id'),
            'redirect_uri' => config('brainify.x.redirect'),
            'scope' => config('brainify.x.scopes'),
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, string $verifier): array
    {
        return $this->token([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('brainify.x.redirect'),
            'code_verifier' => $verifier,
        ]);
    }

    public function me(string $accessToken): array
    {
        return $this->data(Http::withToken($accessToken)->acceptJson()->timeout(20)
            ->get(self::API.'/2/users/me', ['user.fields' => 'profile_image_url']));
    }

    public function freshToken(XAccount $account): string
    {
        if ($account->expires_at->isAfter(now()->addMinutes(3))) {
            return $account->access_token;
        }
        if (! $account->refresh_token) {
            throw new PublishException('انتهت صلاحية ربط إكس. أعد ربط الحساب.');
        }
        $t = $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $account->refresh_token]);
        $account->update(self::tokenAttributes($t));

        return $account->access_token;
    }

    public static function tokenAttributes(array $t): array
    {
        return array_filter([
            'access_token' => $t['access_token'] ?? null,
            'refresh_token' => $t['refresh_token'] ?? null,
            'expires_at' => now()->addSeconds((int) ($t['expires_in'] ?? 7200)),
            'scope' => $t['scope'] ?? null,
        ], fn ($v) => $v !== null);
    }

    public function revoke(XAccount $account): void
    {
        try {
            $this->client()->asForm()->post(self::API.'/2/oauth2/revoke', [
                'token' => $account->access_token, 'token_type_hint' => 'access_token',
            ]);
        } catch (\Throwable) {
            // best effort
        }
    }

    // ---------------------------------------------------------------- media + post

    /** Upload a video in chunks and wait until X finishes processing it. Returns the media id. */
    public function uploadVideo(XAccount $account, string $path, string $mime, int $maxWaitSeconds = 300): string
    {
        $token = $this->freshToken($account);
        $size = filesize($path);
        $api = fn () => Http::withToken($token)->acceptJson()->timeout(120);

        $init = $this->data($api()->asJson()->post(self::API.'/2/media/upload/initialize', [
            'media_type' => $mime === 'video/quicktime' ? 'video/mp4' : $mime,
            'total_bytes' => $size,
            'media_category' => 'tweet_video',
        ]));
        $id = $init['id'] ?? null;
        if (! $id) {
            throw new PublishException('لم يُرجع إكس معرّف الرفع.');
        }

        $handle = fopen($path, 'rb');
        try {
            for ($i = 0; ! feof($handle); $i++) {
                $chunk = fread($handle, self::CHUNK);
                if ($chunk === '' || $chunk === false) {
                    break;
                }
                $res = $api()->attach('media', $chunk, 'chunk'.$i)
                    ->post(self::API."/2/media/upload/{$id}/append", ['segment_index' => $i]);
                if ($res->failed()) {
                    throw new PublishException('توقف رفع المقطع إلى إكس (الجزء '.($i + 1).').');
                }
            }
        } finally {
            fclose($handle);
        }

        $info = $this->data($api()->post(self::API."/2/media/upload/{$id}/finalize"))['processing_info'] ?? null;
        $waited = 0;
        while ($info && in_array($info['state'] ?? '', ['pending', 'in_progress'], true)) {
            $wait = max(1, (int) ($info['check_after_secs'] ?? 3));
            if (($waited += $wait) > $maxWaitSeconds) {
                throw new PublishException('استغرقت معالجة المقطع في إكس وقتًا أطول من المتوقع. حاول لاحقًا.');
            }
            sleep($wait);
            $info = $this->data($api()->get(self::API.'/2/media/upload', ['command' => 'STATUS', 'media_id' => $id]))['processing_info'] ?? null;
        }
        if (($info['state'] ?? 'succeeded') === 'failed') {
            throw new PublishException('رفض إكس المقطع: '.($info['error']['message'] ?? 'صيغة أو مدة غير مدعومة.'));
        }

        return (string) $id;
    }

    /** @return array{id:string} */
    public function post(XAccount $account, string $text, string $mediaId): array
    {
        $response = Http::withToken($this->freshToken($account))->acceptJson()->asJson()->timeout(30)
            ->post(self::API.'/2/tweets', ['text' => $text, 'media' => ['media_ids' => [$mediaId]]]);

        if ($response->status() === 403) {
            throw new PublishException('رفض إكس المنشور. قد تكون مدة المقطع أطول من المسموح لحسابك، أو أن خطة واجهة إكس لا تسمح بالنشر.');
        }

        return $this->data($response);
    }

    // ---------------------------------------------------------------- helpers

    private function client()
    {
        return Http::withBasicAuth((string) config('brainify.x.client_id'), (string) config('brainify.x.client_secret'))->timeout(20);
    }

    private function token(array $params): array
    {
        try {
            $response = $this->client()->asForm()->post(self::API.'/2/oauth2/token', $params + [
                'client_id' => config('brainify.x.client_id'),
            ]);
        } catch (ConnectionException) {
            throw new PublishException('تعذّر الاتصال بإكس. حاول مرة أخرى.');
        }
        $data = $response->json() ?? [];
        if ($response->failed() || empty($data['access_token'])) {
            throw new PublishException('رفض إكس طلب الربط: '.($data['error_description'] ?? $data['error'] ?? 'خطأ غير معروف'));
        }

        return $data;
    }

    private function data(Response $response): array
    {
        $json = $response->json() ?? [];
        if ($response->status() === 429) {
            throw new PublishException('طلبات كثيرة على إكس. انتظر قليلًا ثم حاول.');
        }
        if ($response->status() === 401) {
            throw new PublishException('انتهت صلاحية ربط إكس. أعد ربط الحساب.');
        }
        if ($response->failed()) {
            $detail = $json['detail'] ?? $json['errors'][0]['message'] ?? $json['title'] ?? ('HTTP '.$response->status());
            throw new PublishException('خطأ من إكس: '.$detail);
        }

        return $json['data'] ?? [];
    }
}
