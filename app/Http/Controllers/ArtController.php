<?php

namespace App\Http\Controllers;

use App\Services\BrainifyAi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Site art made once by the AI service and kept (e.g. the vintage typewriter on the welcome page). */
class ArtController extends Controller
{
    public const TYPEWRITER = 'art/typewriter.png';

    private const PROMPT = 'Photorealistic studio product photo of a vintage black 1930s manual typewriter seen from the front, slightly from above, '
        .'centered, with a blank cream sheet of paper rolled into the carriage rising above the machine, warm beige and taupe background with soft '
        .'gradient light, gentle shadow under the machine, round glass keys with metal rims, chrome details, cinematic, high detail. '
        .'The paper is completely blank. No text, no letters, no logos anywhere.';

    public static function hasTypewriter(): bool
    {
        return Storage::disk('local')->exists(self::TYPEWRITER);
    }

    /** Private look at the typewriter welcome before it goes live (shows only once the art exists). */
    public function preview()
    {
        abort_unless(self::hasTypewriter(), 404);

        return view('art.typewriter-preview');
    }

    public function typewriter(BrainifyAi $ai)
    {
        if (! self::hasTypewriter()) {
            $made = Cache::lock('art:typewriter', 300)->get(function () use ($ai) {
                try {
                    Storage::disk('local')->put(self::TYPEWRITER, base64_decode($ai->image(self::PROMPT, 'story')));

                    return true;
                } catch (\Throwable $e) {
                    report($e);

                    return false;
                }
            });
            abort_unless($made && self::hasTypewriter(), 404);
        }

        return response()->file(Storage::disk('local')->path(self::TYPEWRITER), [
            'Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
