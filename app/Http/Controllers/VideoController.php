<?php

namespace App\Http\Controllers;

use App\Jobs\PublishVideoToTikTok;
use App\Jobs\PublishVideoToX;
use App\Models\Video;
use App\Services\BrainifyAi;
use App\Services\BrainifyAiException;
use App\Services\TikTok;
use App\Services\TikTokException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Upload → marketing review for the chosen platform → caption → publish (TikTok, X) → track status. */
class VideoController extends BrainifyController
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('app.videos.index', [
            'brand' => $this->activeBrand($request),
            'brands' => $this->brands($request),
            'videos' => $user->videos()->with('brand')->latest()->paginate(12),
            'account' => $user->tiktok,
            'xAccount' => $user->xAccount,
        ]);
    }

    public function store(Request $request)
    {
        if (! $request->user()->canUse('checks')) {
            $msg = $request->user()->limitMessage('checks');

            return $request->wantsJson()
                ? response()->json(['ok' => false, 'message' => $msg, 'upgrade' => route('billing')], 402)
                : redirect()->route('billing')->with('toast', $msg);
        }

        $max = (int) config('brainify.video.max_mb');
        $data = $request->validate([
            'video' => ['required', 'file', 'mimes:'.implode(',', config('brainify.video.mimes')), 'max:'.($max * 1024)],
            'brand_id' => ['required', 'integer'],
            'platform' => ['required', Rule::in(array_keys(Video::PLATFORMS))],
            'goal' => ['nullable', Rule::in(array_keys(config('brainify.goals')))],
            'caption' => ['nullable', 'string', 'max:2200'],
        ], [
            'video.required' => 'اختر مقطع الفيديو.',
            'video.mimes' => 'الصيغ المدعومة: MP4 و MOV و WebM.',
            'video.max' => "حجم المقطع أكبر من {$max} ميجابايت.",
            'video.uploaded' => "تعذّر رفع الملف. تأكد أن حجمه أقل من {$max} ميجابايت.",
        ]);

        $brand = $this->ownBrand($request, $data['brand_id']);
        $file = $data['video'];
        $path = $file->storeAs('videos/'.$request->user()->id, Str::uuid().'.'.$file->extension(), 'local');

        $video = $request->user()->videos()->create([
            'brand_id' => $brand->id,
            'platform' => $data['platform'],
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $file->getMimeType() ?: 'video/mp4',
            'size' => $file->getSize(),
            'goal' => $data['goal'] ?? 'awareness',
            'caption' => $data['caption'] ?? null,
        ]);

        return $request->wantsJson()
            ? response()->json(['ok' => true, 'redirect' => route('videos.show', $video)])
            : redirect()->route('videos.show', $video);
    }

    public function show(Request $request, Video $video, TikTok $tiktok)
    {
        $this->own($request, $video);
        $account = $video->platform === 'x' ? $request->user()->xAccount : ($video->platform === 'tiktok' ? $request->user()->tiktok : null);

        $creator = null;
        $creatorError = null;
        if ($video->platform === 'tiktok' && $account && in_array($video->status, ['reviewed', 'failed'], true)) {
            try {
                $creator = $tiktok->creatorInfo($account);
            } catch (TikTokException $e) {
                $creatorError = $e->getMessage();
            }
        }

        return view('app.videos.show', compact('video', 'account', 'creator', 'creatorError'));
    }

    /** Runs the marketing review (called by the page right after upload). */
    public function review(Request $request, Video $video, BrainifyAi $ai): JsonResponse
    {
        $this->own($request, $video);
        abort_if($video->isLocked(), 409);
        if (! $request->user()->allows('publish')) {
            $msg = $request->user()->lockMessage('publish');

            return $request->wantsJson()
                ? response()->json(['ok' => false, 'message' => $msg, 'upgrade' => route('billing')], 402)
                : redirect()->route('billing')->with('toast', $msg);
        }

        if (! $video->brand) {
            return response()->json(['ok' => false, 'message' => 'اربط المقطع بعلامة تجارية أولًا.'], 422);
        }

        try {
            $report = $ai->reviewVideo($video->brand, $video->absolutePath(), $video->original_name, [
                'caption' => (string) $video->caption,
                'platform' => $video->platform,
                'goal' => $video->goal,
                'language' => $request->input('language', 'Arabic'),
                'provider' => $request->user()->ai_provider,
            ]);
        } catch (BrainifyAiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $video->update([
            'report' => $report,
            'score' => $report['score'],
            'duration' => data_get($report, 'media.duration'),
            'status' => 'reviewed',
            'error' => null,
        ]);

        return response()->json(['ok' => true, 'reload' => true]);
    }

    public function updateCaption(Request $request, Video $video)
    {
        $this->own($request, $video);
        abort_if($video->isLocked(), 409);
        $video->update($request->validate(['caption' => ['nullable', 'string', 'max:2200']]));

        return back()->with('toast', 'تم حفظ الوصف.');
    }

    public function publish(Request $request, Video $video, TikTok $tiktok)
    {
        $this->own($request, $video);
        abort_if($video->isLocked(), 409);

        if ($video->platform === 'x') {
            return $this->publishToX($request, $video);
        }
        abort_unless($video->platform === 'tiktok', 422, 'النشر المباشر غير متاح لهذه المنصة.');

        $account = $request->user()->tiktok;
        if (! $account) {
            return back()->with('toast', 'اربط حساب تيك توك أولًا.');
        }

        // Creator info is re-read at publish time: settings may have changed since the page loaded.
        try {
            $creator = $tiktok->creatorInfo($account);
        } catch (TikTokException $e) {
            return back()->with('error', $e->getMessage());
        }

        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:2200'],
            'privacy_level' => ['required', Rule::in($creator['privacy_level_options'] ?? [])],
            'allow_comment' => ['boolean'],
            'allow_duet' => ['boolean'],
            'allow_stitch' => ['boolean'],
            'disclose' => ['boolean'],
            'brand_organic' => ['boolean'],
            'brand_content' => ['boolean'],
            'is_aigc' => ['boolean'],
            'consent' => ['accepted'],
        ], [
            'privacy_level.required' => 'اختر من يمكنه مشاهدة المقطع.',
            'privacy_level.in' => 'مستوى الخصوصية غير متاح لهذا الحساب.',
            'consent.accepted' => 'يجب الموافقة على شروط النشر في تيك توك.',
        ]);

        $disclose = $request->boolean('disclose');
        if ($disclose && ! $request->boolean('brand_organic') && ! $request->boolean('brand_content')) {
            return back()->withInput()->with('error', 'عند تفعيل الإفصاح عن المحتوى التجاري، اختر نوعه.');
        }
        if ($disclose && $request->boolean('brand_content') && $data['privacy_level'] === 'SELF_ONLY') {
            return back()->withInput()->with('error', 'المحتوى الممول لا يمكن أن يكون خاصًا (أنا فقط).');
        }
        $maxSec = (int) ($creator['max_video_post_duration_sec'] ?? 600);
        if ($video->duration && $video->duration > $maxSec) {
            return back()->with('error', "مدة المقطع أطول من الحد المسموح لهذا الحساب ({$maxSec} ثانية).");
        }

        $video->update([
            'caption' => $data['caption'] ?? $video->caption,
            'privacy_level' => $data['privacy_level'],
            'allow_comment' => $request->boolean('allow_comment') && ! ($creator['comment_disabled'] ?? false),
            'allow_duet' => $request->boolean('allow_duet') && ! ($creator['duet_disabled'] ?? false),
            'allow_stitch' => $request->boolean('allow_stitch') && ! ($creator['stitch_disabled'] ?? false),
            'brand_organic' => $disclose && $request->boolean('brand_organic'),
            'brand_content' => $disclose && $request->boolean('brand_content'),
            'is_aigc' => $request->boolean('is_aigc'),
            'status' => 'publishing',
            'error' => null,
        ]);

        PublishVideoToTikTok::dispatch($video);

        return redirect()->route('videos.show', $video)->with('toast', 'بدأ إرسال المقطع إلى تيك توك.');
    }

    private function publishToX(Request $request, Video $video)
    {
        if (! $request->user()->xAccount) {
            return back()->with('toast', 'اربط حساب إكس أولًا.');
        }
        $data = $request->validate([
            'caption' => ['required', 'string', 'max:280'],
        ], [
            'caption.required' => 'اكتب نص المنشور.',
            'caption.max' => 'نص منشور إكس لا يتجاوز 280 حرفًا.',
        ]);
        if ($video->duration && $video->duration > 140) {
            return back()->with('error', 'مقاطع إكس حتى 140 ثانية للحسابات العادية. قصّر المقطع ثم أعد رفعه.');
        }

        $video->update(['caption' => $data['caption'], 'status' => 'publishing', 'error' => null]);
        PublishVideoToX::dispatch($video);

        return redirect()->route('videos.show', $video)->with('toast', 'بدأ إرسال المقطع إلى إكس.');
    }

    /** Polled by the page while the platform processes the post. */
    public function status(Request $request, Video $video, TikTok $tiktok): JsonResponse
    {
        $this->own($request, $video);

        if ($video->platform === 'tiktok' && $video->status === 'processing' && $video->publish_id && $request->user()->tiktok) {
            try {
                $s = $tiktok->status($request->user()->tiktok, $video->publish_id);
                $update = ['publish_status' => $s['status']];
                if ($s['status'] === 'PUBLISH_COMPLETE') {
                    $update += ['status' => 'published', 'published_at' => now(), 'post_id' => $s['post_id']];
                } elseif ($s['status'] === 'FAILED') {
                    $update += ['status' => 'failed', 'error' => TikTok::failReason($s['fail_reason'])];
                }
                $video->update($update);
            } catch (TikTokException $e) {
                // keep polling; transient errors are common while TikTok processes
            }
        }

        return response()->json([
            'status' => $video->status,
            'label' => $video->statusLabel(),
            'publish_status' => $video->publish_status,
            'error' => $video->error,
            'done' => in_array($video->status, ['published', 'failed'], true),
        ]);
    }

    /** Streams the file for the in-page preview (supports range requests). */
    public function stream(Request $request, Video $video)
    {
        $this->own($request, $video);

        if ($request->boolean('download')) {
            return response()->download($video->absolutePath(), $video->original_name);
        }

        return response()->file($video->absolutePath(), ['Content-Type' => $video->mime]);
    }

    public function destroy(Request $request, Video $video)
    {
        $this->own($request, $video);
        Storage::disk('local')->delete($video->path);
        $video->delete();

        return redirect()->route('videos.index')->with('toast', 'تم حذف المقطع من Brainify.');
    }

    private function own(Request $request, Video $video): void
    {
        abort_unless($video->user_id === $request->user()->id, 404);
    }
}
