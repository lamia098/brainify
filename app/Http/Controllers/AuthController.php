<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $otpPhone = $request->session()->get('otp_phone');

        return view('auth.login', [
            'via' => self::phoneEnabled() && ($otpPhone || $request->query('via') !== 'email') ? 'phone' : 'email',
            'phoneEnabled' => self::phoneEnabled(),
            'otpPhone' => $otpPhone,
            'countries' => \App\Services\Phone::COUNTRIES,
            'google' => (bool) config('brainify.oauth.google.client_id'),
            'apple' => (bool) config('brainify.oauth.apple.client_id'),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'password.required' => 'كلمة المرور مطلوبة.',
        ]);

        $key = Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'محاولات كثيرة. حاول مرة أخرى بعد '.RateLimiter::availableIn($key).' ثانية.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return $this->boardingPass($request, 'back', $request->session()->pull('url.intended', route('home')));
    }

    public function showRegister()
    {
        return view('auth.register', ['emailSignup' => (bool) config('brainify.signup.email'), 'google' => (bool) config('brainify.oauth.google.client_id')]);
    }

    /** SMS codes are only real when an SMS provider is set; with the log driver the phone option stays hidden. */
    public static function phoneEnabled(): bool
    {
        return config('brainify.sms.driver') !== 'log';
    }

    public function register(Request $request)
    {
        if (! config('brainify.signup.email')) {
            return redirect()->route('register')->with('status', 'يتم إنشاء الحساب بحساب Google للتأكد من أنه حساب حقيقي.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], $this->messages());

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return $this->boardingPass($request, 'new', route('home'));
    }

    /** Every sign-in prints a boarding pass first; then the user continues to $next. */
    private function boardingPass(Request $request, string $kind, string $next)
    {
        return self::boardingPassFor($request, $kind, $next);
    }

    public static function boardingPassFor(Request $request, string $kind, string $next)
    {
        $request->session()->put('ticket', ['kind' => $kind, 'next' => $next]);

        return redirect()->route('welcome');
    }

    public function welcome(Request $request)
    {
        $ticket = $request->session()->pull('ticket');
        if (! $ticket) {
            return redirect()->route('home');
        }

        return view('auth.welcome', ['ticket' => $ticket, 'user' => $request->user()]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']], $this->messages());
        Password::sendResetLink($request->only('email'));

        // Same answer whether or not the email exists, so accounts can't be discovered.
        return back()->with('status', 'إذا كان البريد مسجلًا لدينا، فستصلك رسالة فيها رابط إعادة التعيين.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], $this->messages());

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'تم تغيير كلمة المرور. سجّل الدخول الآن.')
            : back()->withErrors(['email' => 'الرابط غير صالح أو منتهي. اطلب رابطًا جديدًا.']);
    }

    private function messages(): array
    {
        return [
            'name.required' => 'الاسم مطلوب.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique' => 'هذا البريد مسجل مسبقًا. سجّل الدخول بدلًا من ذلك.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.letters' => 'كلمة المرور يجب أن تحتوي على حرف واحد على الأقل.',
            'password.numbers' => 'كلمة المرور يجب أن تحتوي على رقم واحد على الأقل.',
            'terms.accepted' => 'يجب الموافقة على الشروط وسياسة الخصوصية.',
        ];
    }
}
