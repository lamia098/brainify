<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\TikTok;
use App\Services\TikTokException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Sends the file to TikTok (Direct Post, FILE_UPLOAD). With QUEUE_CONNECTION=sync it runs during the
 * request; with database/redis queues run `php artisan queue:work` so big files don't block the page.
 */
class PublishVideoToTikTok implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 1800;

    public function __construct(public Video $video)
    {
    }

    public function handle(TikTok $tiktok): void
    {
        $video = $this->video->fresh();
        $account = $video->user->tiktok;

        if (! $account) {
            $video->update(['status' => 'failed', 'error' => 'حساب تيك توك غير مربوط.']);

            return;
        }

        $caption = trim((string) $video->caption);
        $postInfo = [
            'title' => mb_substr($caption, 0, 2200),
            'privacy_level' => $video->privacy_level,
            'disable_comment' => ! $video->allow_comment,
            'disable_duet' => ! $video->allow_duet,
            'disable_stitch' => ! $video->allow_stitch,
            'brand_organic_toggle' => $video->brand_organic,
            'brand_content_toggle' => $video->brand_content,
            'is_aigc' => $video->is_aigc,
        ];
        if ($cover = data_get($video->report, 'best_cover_second')) {
            $postInfo['video_cover_timestamp_ms'] = (int) round($cover * 1000);
        }

        try {
            $publishId = $tiktok->publishFile($account, $postInfo, $video->absolutePath(), $video->mime);
            $video->update(['status' => 'processing', 'publish_id' => $publishId, 'publish_status' => 'PROCESSING_UPLOAD', 'error' => null]);
        } catch (TikTokException $e) {
            $video->update(['status' => 'failed', 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            $video->update(['status' => 'failed', 'error' => 'تعذّر رفع المقطع إلى تيك توك. حاول مرة أخرى.']);
        }
    }
}
