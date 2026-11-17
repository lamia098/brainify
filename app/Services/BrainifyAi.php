<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Thin HTTP client for the Python AI service (LangChain + OpenAI).
 */
class BrainifyAi
{
    public function post(Brand $brand, array $input): array
    {
        return $this->call('/v1/post', ['brand' => $brand->toAiPayload()] + $input);
    }

    public function multi(Brand $brand, array $input): array
    {
        return $this->call('/v1/multi', ['brand' => $brand->toAiPayload()] + $input);
    }

    public function plan(Brand $brand, array $input): array
    {
        return $this->call('/v1/plan', ['brand' => $brand->toAiPayload()] + $input);
    }

    public function refine(Brand $brand, array $history, string $instruction, string $language, ?string $provider): array
    {
        return $this->call('/v1/refine', [
            'brand' => $brand->toAiPayload(),
            'history' => $history,
            'instruction' => $instruction,
            'language' => $language,
            'provider' => $provider,
        ]);
    }

    /** Marketing-quality review of a video file (multipart upload to the AI service). */
    public function reviewVideo(Brand $brand, string $path, string $filename, array $meta): array
    {
        try {
            $response = Http::timeout(max(300, (int) config('brainify.timeout')))
                ->withHeaders(['X-Brainify-Key' => config('brainify.ai_key')])
                ->acceptJson()
                ->attach('file', fopen($path, 'rb'), $filename)
                ->post($this->url('/v1/video/review'), [
                    'meta' => json_encode(['brand' => $brand->toAiPayload()] + $meta, JSON_UNESCAPED_UNICODE),
                ]);
        } catch (ConnectionException) {
            throw new BrainifyAiException('خدمة التحليل غير متاحة حاليًا. حاول بعد قليل.');
        }

        $data = $response->json() ?? [];
        if ($response->failed() || ! ($data['ok'] ?? false)) {
            throw new BrainifyAiException(is_string($data['message'] ?? null) ? $data['message'] : 'تعذّر تحليل المقطع.');
        }

        return $data['report'];
    }

    // ---------- Designer ----------
    public function design(Brand $brand, array $input): array
    {
        return $this->call('/v1/design', ['brand' => $brand->toAiPayload()] + $input, 300);
    }

    /** A plain AI image (base64 PNG) from a prompt. */
    public function image(string $prompt, string $format = 'story'): string
    {
        return (string) $this->call('/v1/image', ['prompt' => $prompt, 'format' => $format], 300)['image_b64'];
    }

    public function motion(Brand $brand, array $input): array
    {
        return $this->call('/v1/motion', ['brand' => $brand->toAiPayload()] + $input);
    }

    public function soraCreate(string $prompt, int $seconds): array
    {
        return $this->call('/v1/sora', ['prompt' => $prompt, 'seconds' => $seconds]);
    }

    public function soraStatus(string $id): array
    {
        try {
            $response = Http::timeout(30)->withHeaders(['X-Brainify-Key' => config('brainify.ai_key')])->acceptJson()
                ->get($this->url('/v1/sora/'.rawurlencode($id)));
        } catch (ConnectionException) {
            throw new BrainifyAiException('خدمة الفيديو غير متاحة حاليًا.');
        }
        $data = $response->json() ?? [];
        if ($response->failed() || ! ($data['ok'] ?? false)) {
            throw new BrainifyAiException(is_string($data['message'] ?? null) ? $data['message'] : 'تعذّرت متابعة الفيديو.');
        }

        return $data;
    }

    /** Saves the finished Sora MP4 to $target (absolute path). */
    public function soraDownload(string $id, string $target): void
    {
        try {
            $response = Http::timeout(300)->withHeaders(['X-Brainify-Key' => config('brainify.ai_key')])
                ->withOptions(['sink' => $target])
                ->get($this->url('/v1/sora/'.rawurlencode($id).'/content'));
        } catch (ConnectionException) {
            throw new BrainifyAiException('تعذّر تنزيل الفيديو.');
        }
        if ($response->failed()) {
            @unlink($target);
            throw new BrainifyAiException('تعذّر تنزيل الفيديو.');
        }
    }

    public function health(): array
    {
        try {
            return Http::timeout(4)->get($this->url('/health'))->json() ?? ['ok' => false];
        } catch (\Throwable) {
            return ['ok' => false];
        }
    }

    private function call(string $path, array $payload, ?int $timeout = null): array
    {
        try {
            $response = Http::timeout($timeout ?? config('brainify.timeout'))
                ->withHeaders(['X-Brainify-Key' => config('brainify.ai_key')])
                ->acceptJson()
                ->post($this->url($path), array_filter($payload, fn ($v) => $v !== null));
        } catch (ConnectionException) {
            throw new BrainifyAiException('خدمة الذكاء الاصطناعي غير متاحة حاليًا. تأكد من تشغيلها: uvicorn app.main:app --port 8001');
        }

        $data = $response->json() ?? [];

        if ($response->failed() || ! ($data['ok'] ?? false)) {
            $message = $data['message'] ?? $data['detail'] ?? 'حدث خطأ في خدمة الذكاء الاصطناعي.';
            if (is_array($message)) {
                $message = 'البيانات المرسلة غير مكتملة.';
            }
            throw new BrainifyAiException($message);
        }

        return $data;
    }

    private function url(string $path): string
    {
        return rtrim(config('brainify.ai_url'), '/').$path;
    }
}
