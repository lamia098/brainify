<?php

namespace App\Http\Controllers;

use App\Models\Design;
use App\Services\BrainifyAi;
use App\Services\BrainifyAiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Brainify Designer: on-brand post designs, motion graphics (rendered in the browser), and Sora videos. */
class DesignerController extends BrainifyController implements HasMiddleware
{
    public const TEMPLATES = ['frame' => 'إطار', 'split' => 'نصفين', 'badge' => 'ختم'];

    public function __construct(private BrainifyAi $ai)
    {
    }

    public static function middleware(): array
    {
        return [new Middleware(function ($request, $next) {
            abort_unless($request->user()?->canSeeDesigner(), 404);

            return $next($request);
        })];
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('app.designer', [
            'brand' => $this->activeBrand($request),
            'brands' => $this->brands($request),
            'designs' => $user->designs()->with('brand')->latest()->limit(24)->get()->map(fn ($d) => $this->present($d)),
            'canSora' => $user->allows('sora'),
            'templates' => self::TEMPLATES,
        ]);
    }

    public function design(Request $request): JsonResponse
    {
        $data = $request->validate([
            'brand_id' => ['required', 'integer'],
            'idea' => ['required', 'string', 'min:2', 'max:1000'],
            'format' => ['required', Rule::in(['square', 'story'])],
            'template' => ['required', Rule::in(array_keys(self::TEMPLATES))],
            'style' => ['nullable', 'string', 'max:200'],
            'with_image' => ['boolean'],
        ], ['idea.required' => 'اكتب فكرة التصميم.']);
        if ($limited = $this->overLimit($request, 'designs')) {
            return $limited;
        }
        $brand = $this->ownBrand($request, $data['brand_id']);

        try {
            $result = $this->ai->design($brand, [
                'idea' => $data['idea'], 'format' => $data['format'], 'style' => $data['style'] ?? '',
                'with_image' => $request->boolean('with_image', true),
                'provider' => $request->user()->ai_provider,
            ]);
        } catch (BrainifyAiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $path = null;
        if (! empty($result['image_b64'])) {
            $path = 'designs/'.$request->user()->id.'/'.Str::uuid().'.png';
            Storage::disk('local')->put($path, base64_decode($result['image_b64']));
        }

        $design = $request->user()->designs()->create([
            'brand_id' => $brand->id, 'kind' => 'image', 'format' => $data['format'], 'template' => $data['template'],
            'idea' => $data['idea'], 'headline' => Str::limit($result['copy']['headline'] ?? '', 250, ''),
            'subline' => Str::limit($result['copy']['subline'] ?? '', 250, ''), 'cta' => Str::limit($result['copy']['cta'] ?? '', 250, ''),
            'image_path' => $path,
        ]);

        return response()->json(['ok' => true, 'item' => $this->present($design->load('brand'))]);
    }

    public function motion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'brand_id' => ['required', 'integer'],
            'idea' => ['required', 'string', 'min:2', 'max:1000'],
        ], ['idea.required' => 'اكتب فكرة الفيديو.']);
        if ($limited = $this->overLimit($request, 'designs')) {
            return $limited;
        }
        $brand = $this->ownBrand($request, $data['brand_id']);

        try {
            $script = $this->ai->motion($brand, ['idea' => $data['idea'], 'provider' => $request->user()->ai_provider]);
        } catch (BrainifyAiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $design = $request->user()->designs()->create([
            'brand_id' => $brand->id, 'kind' => 'motion', 'format' => 'story', 'idea' => $data['idea'],
            'headline' => Str::limit($script['scenes'][0]['text'] ?? '', 250, ''), 'cta' => Str::limit($script['cta'] ?? '', 250, ''),
            'script' => ['scenes' => $script['scenes'] ?? [], 'cta' => $script['cta'] ?? '', 'sora_prompt' => $script['sora_prompt'] ?? ''],
        ]);

        return response()->json(['ok' => true, 'item' => $this->present($design->load('brand'))]);
    }

    public function sora(Request $request): JsonResponse
    {
        $data = $request->validate([
            'brand_id' => ['required', 'integer'],
            'idea' => ['required', 'string', 'min:2', 'max:1000'],
            'seconds' => ['required', Rule::in([4, 8, 12])],
        ], ['idea.required' => 'اكتب فكرة الفيديو.']);
        if (! $request->user()->allows('sora')) {
            return response()->json(['ok' => false, 'message' => $request->user()->lockMessage('sora'), 'upgrade' => route('billing')], 402);
        }
        if ($limited = $this->overLimit($request, 'sora')) {
            return $limited;
        }
        $brand = $this->ownBrand($request, $data['brand_id']);

        try {
            $script = $this->ai->motion($brand, ['idea' => $data['idea'], 'provider' => $request->user()->ai_provider]);
            $prompt = trim($script['sora_prompt'] ?? '') ?: $data['idea'];
            $job = $this->ai->soraCreate($prompt, (int) $data['seconds']);
        } catch (BrainifyAiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $design = $request->user()->designs()->create([
            'brand_id' => $brand->id, 'kind' => 'sora', 'format' => 'story', 'idea' => $data['idea'],
            'headline' => Str::limit($script['scenes'][0]['text'] ?? $data['idea'], 250, ''),
            'script' => ['sora_prompt' => $prompt, 'seconds' => (int) $data['seconds']],
            'provider_id' => $job['id'], 'status' => $job['status'] ?? 'queued', 'progress' => (int) ($job['progress'] ?? 0),
        ]);

        return response()->json(['ok' => true, 'item' => $this->present($design->load('brand'))]);
    }

    /** Polled by the page while a Sora video renders. */
    public function status(Request $request, Design $design): JsonResponse
    {
        $this->own($request, $design);
        if ($design->kind === 'sora' && ! in_array($design->status, ['completed', 'failed'], true)) {
            try {
                $s = $this->ai->soraStatus($design->provider_id);
                $design->status = $s['status'] ?? $design->status;
                $design->progress = (int) ($s['progress'] ?? $design->progress);
                if ($design->status === 'completed') {
                    $path = 'designs/'.$design->user_id.'/'.Str::uuid().'.mp4';
                    Storage::disk('local')->makeDirectory(dirname($path));
                    $this->ai->soraDownload($design->provider_id, Storage::disk('local')->path($path));
                    $design->video_path = $path;
                } elseif ($design->status === 'failed') {
                    $design->error = Str::limit((string) ($s['error'] ?? 'تعذّر إنشاء الفيديو.'), 250);
                }
                $design->save();
            } catch (BrainifyAiException $e) {
                return response()->json(['ok' => true, 'item' => $this->present($design->load('brand')), 'note' => $e->getMessage()]);
            }
        }

        return response()->json(['ok' => true, 'item' => $this->present($design->load('brand'))]);
    }

    public function file(Request $request, Design $design, string $which)
    {
        $this->own($request, $design);
        $path = $which === 'video' ? $design->video_path : $design->image_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $which === 'video' ? 'video/mp4' : 'image/png',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(Request $request, Design $design): JsonResponse
    {
        $this->own($request, $design);
        foreach ([$design->image_path, $design->video_path] as $p) {
            if ($p) {
                Storage::disk('local')->delete($p);
            }
        }
        $design->delete();

        return response()->json(['ok' => true]);
    }

    private function own(Request $request, Design $design): void
    {
        abort_unless($design->user_id === $request->user()->id, 404);
    }

    private function overLimit(Request $request, string $key): ?JsonResponse
    {
        $user = $request->user();
        if ($user->canUse($key)) {
            return null;
        }

        return response()->json(['ok' => false, 'message' => $user->limitMessage($key), 'upgrade' => route('billing')], 402);
    }

    private function present(Design $d): array
    {
        return [
            'id' => $d->id,
            'kind' => $d->kind,
            'format' => $d->format,
            'template' => $d->template ?? 'frame',
            'idea' => $d->idea,
            'headline' => $d->headline,
            'subline' => $d->subline,
            'cta' => $d->cta,
            'image' => $d->image_path ? route('designer.file', [$d, 'image']) : null,
            'video' => $d->video_path ? route('designer.file', [$d, 'video']) : null,
            'script' => $d->script,
            'status' => $d->status,
            'progress' => $d->progress,
            'error' => $d->error,
            'status_url' => route('designer.status', $d),
            'delete_url' => route('designer.destroy', $d),
            'brand' => ['name' => $d->brand?->name ?? '', 'color' => $d->brand?->color ?? '#26294A'],
            'date' => $d->created_at?->format('Y/m/d'),
        ];
    }
}
