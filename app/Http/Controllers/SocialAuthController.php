<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AppleClientSecret;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * "Continue with Google / Apple".
 * Apple posts back cross-site (response_mode=form_post), so its callback is CSRF-exempt and
 * checks `state` against a SameSite=None cookie instead of the session.
 */
class SocialAuthController extends Controller
{
    public const PROVIDERS = ['google', 'apple'];

    public function redirect(Request $request, string $provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        if (! $this->configure($provider)) {
            return redirect()->route('login')->with('status', 'تسجيل الدخول عبر '.ucfirst($provider).' غير مفعّل بعد.');
        }

        if ($provider === 'apple') {
            $state = Str::random(40);
            Cookie::queue(Cookie::make('apple_state', $state, 10, '/', null, true, true, false, 'none'));

            return Socialite::driver('apple')->stateless()->scopes(['name', 'email'])
                ->with(['state' => $state, 'response_mode' => 'form_post'])->redirect();
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        if (! $this->configure($provider) || $request->filled('error')) {
            return redirect()->route('login')->with('status', 'أُلغي تسجيل الدخول.');
        }

        try {
            if ($provider === 'apple') {
                $expected = (string) $request->cookie('apple_state');
                abort_unless($expected && hash_equals($expected, (string) $request->input('state')), 419);
                $social = Socialite::driver('apple')->stateless()->user();
            } else {
                $social = Socialite::driver('google')->user();
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->with('status', 'تعذّر تسجيل الدخول. حاول مرة أخرى.');
        }

        $idField = $provider.'_id';
        $email = $social->getEmail();
        $user = User::where($idField, $social->getId())->first()
            ?? ($email ? User::where('email', $email)->first() : null);

        $isNew = ! $user;
        if ($isNew) {
            // Real people only: a new account needs an email the provider has verified.
            $verified = $provider === 'apple' || filter_var(data_get($social->user, 'email_verified', data_get($social->user, 'verified_email', false)), FILTER_VALIDATE_BOOLEAN);
            if (! $email || ! $verified) {
                return redirect()->route('login')->with('status', 'نحتاج حساب Google ببريد مؤكَّد لإنشاء حساب جديد.');
            }
            // Apple sends the name only on the first authorisation, as JSON in the `user` field
            $appleName = trim(implode(' ', (array) data_get(json_decode((string) $request->input('user'), true), 'name', [])));
            $user = User::create([
                'name' => $social->getName() ?: $appleName ?: ($email ? Str::before($email, '@') : 'مستخدم Brainify'),
                'email' => $email,
                'avatar_url' => $social->getAvatar(),
                $idField => $social->getId(),
            ]);
        } else {
            $user->forceFill([$idField => $social->getId(), 'avatar_url' => $user->avatar_url ?: $social->getAvatar()])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        Cookie::queue(Cookie::forget('apple_state'));

        return AuthController::boardingPassFor($request, $isNew ? 'new' : 'back', route('home'));
    }

    /** Socialite reads config('services.*'); we keep the keys in config/brainify.php. */
    private function configure(string $provider): bool
    {
        $c = config("brainify.oauth.$provider");
        if (empty($c['client_id'])) {
            return false;
        }
        if ($provider === 'apple') {
            if (empty($c['team_id']) || empty($c['key_id']) || empty($c['private_key'])) {
                return false;
            }
            $c['client_secret'] = AppleClientSecret::make($c['team_id'], $c['client_id'], $c['key_id'], $c['private_key']);
        }
        config(["services.$provider" => $c]);

        return true;
    }
}
