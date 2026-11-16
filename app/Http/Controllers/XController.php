<?php

namespace App\Http\Controllers;

use App\Services\PublishException;
use App\Services\X;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class XController extends Controller
{
    public function connect(Request $request, X $x)
    {
        if (! config('brainify.x.client_id')) {
            return back()->with('toast', 'لم تُضبط مفاتيح تطبيق إكس بعد (X_CLIENT_ID).');
        }
        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put(['x_state' => $state, 'x_verifier' => $verifier, 'x_return' => url()->previous()]);

        return redirect()->away($x->authorizeUrl($state, $verifier));
    }

    public function callback(Request $request, X $x)
    {
        $return = $request->session()->pull('x_return', route('videos.index'));
        $state = $request->session()->pull('x_state');
        $verifier = $request->session()->pull('x_verifier');

        if (! $state || ! hash_equals($state, (string) $request->query('state'))) {
            return redirect($return)->with('toast', 'انتهت جلسة الربط. حاول مرة أخرى.');
        }
        if ($request->query('error')) {
            return redirect($return)->with('toast', 'أُلغي ربط إكس.');
        }

        try {
            $tokens = $x->exchangeCode((string) $request->query('code'), (string) $verifier);
            $me = $x->me($tokens['access_token']);
        } catch (PublishException $e) {
            return redirect($return)->with('toast', $e->getMessage());
        }

        $request->user()->xAccount()->updateOrCreate([], X::tokenAttributes($tokens) + [
            'x_user_id' => $me['id'] ?? '',
            'username' => $me['username'] ?? null,
            'name' => $me['name'] ?? null,
            'avatar_url' => $me['profile_image_url'] ?? null,
        ]);

        return redirect($return)->with('toast', 'تم ربط حساب إكس.');
    }

    public function disconnect(Request $request, X $x)
    {
        if ($account = $request->user()->xAccount) {
            $x->revoke($account);
            $account->delete();
        }

        return back()->with('toast', 'تم إلغاء ربط إكس.');
    }
}
