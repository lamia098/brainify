<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\ChatMessage;
use App\Models\GeneratedContent;
use App\Services\BrainifyAi;
use App\Services\BrainifyAiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudioController extends BrainifyController
{
    public function __construct(private BrainifyAi $ai)
    {
    }

    public function index(Request $request)
    {
        return view('app.studio', [
            'brands' => $this->brands($request),
            'brand' => $this->activeBrand($request),
            'recent' => GeneratedContent::whereIn('brand_id', $this->brands($request)->pluck('id'))
                ->latest()->take(4)->get(),
        ]);
    }

    /** One post for one platform. */
    public function post(Request $request): JsonResponse
    {
        $data = $this->validateGenerate($request, multi: false);
        if ($limited = $this->overLimit($request, 1)) {
            return $limited;
        }
        $data['provider'] ??= $request->user()->ai_provider;
        $brand = $this->ownBrand($request, $data['brand_id']);

        try {
            $result = $this->ai->post($brand, $this->aiInput($data) + ['platform' => $data['platform']]);
        } catch (BrainifyAiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $content = $this->store($brand, $data, $data['platform'], $result);

        return response()->json(['ok' => true, 'item' => $this->present($content, $result['validation'])]);
    }

    /** The same idea for several platforms at once (RunnableParallel in the AI service). */
    public function multi(Request $request): JsonResponse
    {
        $data = $this->validateGenerate($request, multi: true);
        if ($limited = $this->overLimit($request, count($data['platforms']))) {
            return $limited;
        }
        $data['provider'] ??= $request->user()->ai_provider;
        $brand = $this->ownBrand($request, $data['brand_id']);

        try {
            $result = $this->ai->multi($brand, $this->aiInput($data) + ['platforms' => $data['platforms']]);
        } catch (BrainifyAiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $items = [];
        foreach ($result['results'] as $platform => $one) {
            if (isset($one['error'])) {
                $items[] = ['platform' => $platform, 'error' => $one['error']];
                continue;
            }
            $items[] = $this->present($this->store($brand, $data, $platform, $one), $one['validation']);
        }

        return response()->json(['ok' => true, 'items' => $items]);
    }

    /** Conversational editing with memory: history comes from chat_messages. */
    public function refine(Request $request): JsonResponse
    {
        $data = $request->validate([
            'content_id' => ['required', 'integer'],
            'instruction' => ['required', 'string', 'max:600'],
        ], ['instruction.required' => 'اكتب التعديل المطلوب، مثل: اختصر المنشور.']);

        $content = GeneratedContent::whereIn('brand_id', $this->brands($request)->pluck('id'))
            ->findOrFail($data['content_id']);
        $brand = $content->brand;

        $history = ChatMessage::where('session_id', $content->session_id)->oldest()->get()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->message])->values()->all();

        try {
            $result = $this->ai->refine($brand, $history, $data['instruction'], $content->language, $content->provider);
        } catch (BrainifyAiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $text = $result['text'];
        $this->remember($brand, $content->session_id, 'user', $data['instruction']);
        $this->remember($brand, $content->session_id, 'assistant', $text);

        preg_match_all('/(?<!\w)#[\w\x{0600}-\x{06FF}]+/u', $text, $tags);
        $body = trim(preg_replace('/(?<!\w)#[\w\x{0600}-\x{06FF}]+/u', '', $text));
        $content->update([
            'body' => $body !== '' ? $body : $text,
            'hashtags' => $tags[0] ? implode(' ', $tags[0]) : $content->hashtags,
            'character_count' => mb_strlen($text),
        ]);

        return response()->json(['ok' => true, 'item' => $this->present($content->fresh())]);
    }

    // ------------------------------------------------------------------

    /** Plan limit for posts this month; a JSON answer the Studio can show, or null when there is room. */
    private function overLimit(Request $request, int $needed): ?JsonResponse
    {
        $user = $request->user();
        if ($user->canUse('posts', $needed)) {
            return null;
        }

        return response()->json(['ok' => false, 'message' => $user->limitMessage('posts'), 'upgrade' => route('billing')], 402);
    }

    private function validateGenerate(Request $request, bool $multi): array
    {
        $platforms = array_keys(config('brainify.platforms'));

        return $request->validate([
            'brand_id' => ['required', 'integer'],
            'product' => ['required', 'string', 'min:2', 'max:1500'],
            'platform' => [$multi ? 'nullable' : 'required', Rule::in($platforms)],
            'platforms' => [$multi ? 'required' : 'nullable', 'array', 'min:1'],
            'platforms.*' => [Rule::in($platforms)],
            'language' => ['required', Rule::in(['Arabic', 'English'])],
            'provider' => ['nullable', Rule::in(array_keys(config('brainify.providers')))],
            'goal' => ['nullable', Rule::in(array_keys(config('brainify.goals')))],
            'tone' => ['nullable', 'string', 'max:200'],
            'audience' => ['nullable', 'string', 'max:500'],
        ], [
            'brand_id.required' => 'أضف علامة تجارية أولًا.',
            'product.required' => 'اكتب وصف المنتج أو الفكرة.',
            'product.min' => 'وصف المنتج قصير جدًا.',
            'platforms.required' => 'اختر منصة واحدة على الأقل.',
        ]);
    }

    private function aiInput(array $data): array
    {
        return [
            'product' => $data['product'],
            'language' => $data['language'],
            'provider' => $data['provider'] ?? config('brainify.default_provider'),
            'goal' => $data['goal'] ?? 'awareness',
            'tone' => $data['tone'] ?? null,
            'audience' => $data['audience'] ?? null,
        ];
    }

    private function store(Brand $brand, array $data, string $platform, array $result): GeneratedContent
    {
        $post = $result['post'];
        $session = (string) Str::uuid();

        $content = $brand->contents()->create([
            'session_id' => $session,
            'platform' => $platform,
            'language' => $data['language'],
            'provider' => $data['provider'] ?? config('brainify.default_provider'),
            'goal' => $data['goal'] ?? 'awareness',
            'tone' => $data['tone'] ?? $brand->tone,
            'audience' => $data['audience'] ?? $brand->audience,
            'product' => $data['product'],
            'hook' => $post['hook'] ?? null,
            'body' => $post['post'],
            'hashtags' => collect($post['hashtags'] ?? [])->map(fn ($t) => '#'.ltrim($t, '#'))->implode(' '),
            'call_to_action' => $post['call_to_action'] ?? null,
            'character_count' => $result['validation']['character_count'] ?? mb_strlen($result['full_text'] ?? ''),
        ]);

        // seed the memory, like seed_memory() in the notebook
        $this->remember($brand, $session, 'user', "اكتب منشور {$platform} عن: {$data['product']}");
        $this->remember($brand, $session, 'assistant', $content->fullText());

        return $content;
    }

    private function remember(Brand $brand, string $session, string $role, string $message): void
    {
        $brand->messages()->create(['session_id' => $session, 'role' => $role, 'message' => $message]);
    }

    private function present(GeneratedContent $c, ?array $validation = null): array
    {
        $limit = config("brainify.platforms.{$c->platform}.limit");

        return [
            'id' => $c->id,
            'platform' => $c->platform,
            'hook' => $c->hook,
            'body' => $c->body,
            'hashtags' => $c->hashtags,
            'cta' => $c->call_to_action,
            'full_text' => $c->fullText(),
            'provider' => $c->provider,
            'chars' => $validation['character_count'] ?? $c->character_count,
            'limit' => $limit,
            'valid' => $validation['valid'] ?? $c->character_count <= $limit,
            'errors' => $validation['errors'] ?? [],
        ];
    }
}
