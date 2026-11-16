<?php

namespace App\Http\Controllers;

use App\Services\TikTok;
use App\Services\TikTokException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TikTokController extends Controller
{
    public function connect(Request $request, TikTok $tiktok)
    {
        if (! config('brainify.tiktok.client_key')) {
            return back()->with('toast', 'لم تُضبط مفاتيح تطبيق تيك توك بعد (TIKTOK_CLIENT_KEY).');
        }

        $state = Str::random(40);
        $request->session()->put('tiktok_state', $state);
        $request->session()->put('tiktok_return', url()->previous());

        return redirect()->away($tiktok->authorizeUrl($state));
    }

    public function callback(Request $request, TikTok $tiktok)
    {
        $return = $request->session()->pull('tiktok_return', route('videos.index'));
        $expected = $request->session()->pull('tiktok_state');

        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect($return)->with('toast', 'انتهت جلسة الربط. حاول مرة أخرى.');
        }
        if ($request->query('error')) {
            return redirect($return)->with('toast', 'أُلغي ربط تيك توك.');
        }

        try {
            $tokens = $tiktok->exchangeCode((string) $request->query('code'));
            $profile = $tiktok->userInfo($tokens['access_token']);
        } catch (TikTokException $e) {
            return redirect($return)->with('toast', $e->getMessage());
        }

        $request->user()->tiktok()->updateOrCreate([], TikTok::tokenAttributes($tokens) + [
            'display_name' => $profile['display_name'] ?? null,
            'avatar_url' => $profile['avatar_url'] ?? null,
        ]);

        if (! str_contains((string) ($tokens['scope'] ?? ''), 'video.publish')) {
            return redirect($return)->with('toast', 'تم الربط، لكن بدون صلاحية النشر. أعد الربط ووافق على نشر المقاطع.');
        }

        return redirect($return)->with('toast', 'تم ربط حساب تيك توك.');
    }

    public function disconnect(Request $request, TikTok $tiktok)
    {
        if ($account = $request->user()->tiktok) {
            $tiktok->revoke($account);
            $account->delete();
        }

        return back()->with('toast', 'تم إلغاء ربط تيك توك.');
    }
}
