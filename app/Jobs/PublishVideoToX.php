<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\PublishException;
use App\Services\X;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Upload the video to X (chunked), wait for processing, then publish the post. */
class PublishVideoToX implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 1200;

    public function __construct(public Video $video)
    {
    }

    public function handle(X $x): void
    {
        $video = $this->video->fresh();
        $account = $video->user->xAccount;
        if (! $account) {
            $video->update(['status' => 'failed', 'error' => 'حساب إكس غير مربوط.']);

            return;
        }

        try {
            $mediaId = $x->uploadVideo($account, $video->absolutePath(), $video->mime);
            $video->update(['status' => 'processing', 'publish_id' => $mediaId, 'publish_status' => 'MEDIA_READY']);

            $post = $x->post($account, mb_substr(trim((string) $video->caption), 0, 280), $mediaId);
            $id = $post['id'] ?? null;
            $video->update([
                'status' => 'published',
                'publish_status' => 'PUBLISHED',
                'post_id' => $id,
                'post_url' => $id ? 'https://x.com/'.($account->username ?: 'i').'/status/'.$id : null,
                'published_at' => now(),
                'error' => null,
            ]);
        } catch (PublishException $e) {
            $video->update(['status' => 'failed', 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            $video->update(['status' => 'failed', 'error' => 'تعذّر النشر على إكس. حاول مرة أخرى.']);
        }
    }
}
