<?php

namespace App\Services;

use App\Models\TikTokAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * TikTok Login Kit (OAuth v2, web) + Content Posting API (Direct Post).
 * Docs: developers.tiktok.com — login-kit-web, content-posting-api-reference-direct-post,
 *       content-posting-api-media-transfer-guide, content-posting-api-reference-query-creator-info.
 */
class TikTok
{
    private const AUTH_URL = 'https://www.tiktok.com/v2/auth/authorize/';
    private const API = 'https://open.tiktokapis.com';

    private const MB = 1048576;

    // ---------------------------------------------------------------- OAuth

    public function authorizeUrl(string $state): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_key' => config('brainify.tiktok.client_key'),
            'scope' => config('brainify.tiktok.scopes'),
            'response_type' => 'code',
            'redirect_uri' => config('brainify.tiktok.redirect'),
            'state' => $state,
        ]);
    }

    /** Exchange the callback code for tokens (web apps: no PKCE). */
    public function exchangeCode(string $code): array
    {
        return $this->tokenRequest([
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => config('brainify.tiktok.redirect'),
        ]);
    }

    public function userInfo(string $accessToken): array
    {
        $response = $this->http($accessToken)
            ->get(self::API.'/v2/user/info/', ['fields' => 'open_id,avatar_url,display_name']);

        return $this->data($response)['user'] ?? [];
    }

    public function revoke(TikTokAccount $account): void
    {
        try {
            Http::asForm()->timeout(15)->post(self::API.'/v2/oauth/revoke/', [
                'client_key' => config('brainify.tiktok.client_key'),
                'client_secret' => config('brainify.tiktok.client_secret'),
                'token' => $account->access_token,
            ]);
        } catch (\Throwable) {
            // best effort: the local record is deleted anyway
        }
    }

    /** Access tokens last 24h; refresh a few minutes early. */
    public function freshToken(TikTokAccount $account): string
    {
        if ($account->expires_at->isAfter(now()->addMinutes(5))) {
            return $account->access_token;
        }

        if ($account->refresh_expires_at && $account->refresh_expires_at->isPast()) {
            throw new TikTokException('انتهت صلاحية ربط تيك توك. أعد ربط الحساب من صفحة الحساب.', 'refresh_expired');
        }

        $tokens = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $account->refresh_token]);
        $account->update(self::tokenAttributes($tokens));

        return $account->access_token;
    }

    public static function tokenAttributes(array $t): array
    {
        return array_filter([
            'access_token' => $t['access_token'] ?? null,
            'refresh_token' => $t['refresh_token'] ?? null,
            'expires_at' => now()->addSeconds((int) ($t['expires_in'] ?? 86400)),
            'refresh_expires_at' => isset($t['refresh_expires_in']) ? now()->addSeconds((int) $t['refresh_expires_in']) : null,
            'scope' => $t['scope'] ?? null,
            'open_id' => $t['open_id'] ?? null,
        ], fn ($v) => $v !== null);
    }

    // ---------------------------------------------------------------- Direct Post

    /** Must be called before every post: privacy options, interaction limits, max duration. */
    public function creatorInfo(TikTokAccount $account): array
    {
        $response = $this->http($this->freshToken($account))
            ->post(self::API.'/v2/post/publish/creator_info/query/', (object) []);

        return $this->data($response);
    }

    /**
     * Initialise a Direct Post with FILE_UPLOAD and send the file in chunks.
     * Chunk rules: 5–64 MB per chunk, last chunk may be up to 128 MB, files < 5 MB go whole,
     * total_chunk_count = floor(size / chunk_size), 1–1000 chunks, sent in order.
     */
    public function publishFile(TikTokAccount $account, array $postInfo, string $path, string $mime): string
    {
        $size = filesize($path);
        [$chunkSize, $count] = self::chunking($size);

        $response = $this->http($this->freshToken($account))->post(self::API.'/v2/post/publish/video/init/', [
            'post_info' => $postInfo,
            'source_info' => [
                'source' => 'FILE_UPLOAD',
                'video_size' => $size,
                'chunk_size' => $chunkSize,
                'total_chunk_count' => $count,
            ],
        ]);
        $data = $this->data($response);
        $publishId = $data['publish_id'] ?? null;
        $uploadUrl = $data['upload_url'] ?? null;
        if (! $publishId || ! $uploadUrl) {
            throw new TikTokException('لم يُرجع تيك توك رابط الرفع.');
        }

        $handle = fopen($path, 'rb');
        try {
            for ($i = 0; $i < $count; $i++) {
                $start = $i * $chunkSize;
                $length = $i === $count - 1 ? $size - $start : $chunkSize;   // last chunk absorbs the remainder
                fseek($handle, $start);
                $bytes = fread($handle, $length);

                $put = Http::timeout(600)->withHeaders([
                    'Content-Type' => $mime,
                    'Content-Length' => (string) $length,
                    'Content-Range' => sprintf('bytes %d-%d/%d', $start, $start + $length - 1, $size),
                ])->withBody($bytes, $mime)->put($uploadUrl);

                if (! in_array($put->status(), [200, 201, 206], true)) {
                    throw new TikTokException('توقف رفع المقطع إلى تيك توك (الجزء '.($i + 1).' من '.$count.').');
                }
            }
        } finally {
            fclose($handle);
        }

        return $publishId;
    }

    /** @return array{status:string, fail_reason:?string, post_id:?string} */
    public function status(TikTokAccount $account, string $publishId): array
    {
        $data = $this->data($this->http($this->freshToken($account))
            ->post(self::API.'/v2/post/publish/status/fetch/', ['publish_id' => $publishId]));

        $ids = $data['publicaly_available_post_id'] ?? $data['publicly_available_post_id'] ?? [];

        return [
            'status' => $data['status'] ?? 'PROCESSING_UPLOAD',
            'fail_reason' => $data['fail_reason'] ?? null,
            'post_id' => $ids[0] ?? null,
        ];
    }

    /** @return array{0:int,1:int} [chunk_size, total_chunk_count] */
    public static function chunking(int $size): array
    {
        if ($size <= 64 * self::MB) {
            return [$size, 1];          // whole file in one request (files under 5 MB must go whole)
        }
        $chunk = 10 * self::MB;

        return [$chunk, intdiv($size, $chunk)];  // last chunk carries the remainder (< 20 MB)
    }

    // ---------------------------------------------------------------- helpers

    private function tokenRequest(array $params): array
    {
        try {
            $response = Http::asForm()->timeout(20)->post(self::API.'/v2/oauth/token/', $params + [
                'client_key' => config('brainify.tiktok.client_key'),
                'client_secret' => config('brainify.tiktok.client_secret'),
            ]);
        } catch (ConnectionException) {
            throw new TikTokException('تعذّر الاتصال بتيك توك. حاول مرة أخرى.');
        }

        $data = $response->json() ?? [];
        if ($response->failed() || ! empty($data['error']) || empty($data['access_token'])) {
            throw new TikTokException('رفض تيك توك طلب الربط: '.($data['error_description'] ?? $data['error'] ?? 'خطأ غير معروف'));
        }

        return $data;
    }

    private function http(string $token)
    {
        return Http::withToken($token)->acceptJson()->asJson()->timeout(30)
            ->withHeaders(['Content-Type' => 'application/json; charset=UTF-8']);
    }

    private function data(Response $response): array
    {
        $json = $response->json() ?? [];
        $code = $json['error']['code'] ?? ($response->successful() ? 'ok' : 'http_'.$response->status());
        if ($code !== 'ok') {
            throw new TikTokException(self::message($code, $json['error']['message'] ?? ''), $code);
        }

        return $json['data'] ?? [];
    }

    public static function message(string $code, string $fallback = ''): string
    {
        return match ($code) {
            'access_token_invalid', 'refresh_expired' => 'انتهت صلاحية ربط تيك توك. أعد ربط الحساب.',
            'scope_not_authorized' => 'الحساب لم يمنح صلاحية النشر. أعد الربط ووافق على صلاحية نشر المقاطع.',
            'spam_risk_too_many_posts' => 'وصل الحساب للحد اليومي من النشر عبر التطبيقات. حاول غدًا.',
            'spam_risk_user_banned_from_posting' => 'تيك توك أوقف النشر من هذا الحساب مؤقتًا.',
            'reached_active_user_cap' => 'وصل التطبيق للحد اليومي من المستخدمين. حاول لاحقًا.',
            'unaudited_client_can_only_post_to_private_accounts' => 'التطبيق لم يُعتمد من تيك توك بعد، لذا يمكن النشر فقط في الحسابات الخاصة. اجعل حسابك خاصًا مؤقتًا أو انتظر اعتماد التطبيق.',
            'privacy_level_option_mismatch' => 'مستوى الخصوصية المختار غير متاح لهذا الحساب. أعد اختياره.',
            'rate_limit_exceeded' => 'طلبات كثيرة خلال دقيقة. انتظر قليلًا ثم حاول.',
            default => 'خطأ من تيك توك'.($fallback ? ': '.$fallback : ' ('.$code.')'),
        };
    }

    public static function failReason(?string $reason): string
    {
        return match ($reason) {
            'duration_check_failed' => 'مدة المقطع لا تطابق شروط تيك توك.',
            'file_format_check_failed' => 'صيغة الملف غير مدعومة.',
            'frame_rate_check_failed' => 'معدل الإطارات غير مدعوم.',
            'picture_size_check_failed' => 'أبعاد المقطع غير مدعومة.',
            'video_pull_failed', 'internal' => 'خطأ داخلي في تيك توك. أعد المحاولة.',
            'spam_risk_too_many_posts', 'spam_risk_too_many_pending_share' => 'وصل الحساب للحد اليومي من النشر.',
            'auth_removed', 'publish_cancelled' => 'أُلغي النشر أو أُزيلت صلاحية التطبيق.',
            default => $reason ? 'رفض تيك توك المقطع: '.$reason : 'رفض تيك توك المقطع.',
        };
    }
}
