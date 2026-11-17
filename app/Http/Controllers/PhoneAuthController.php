<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Phone;
use App\Services\Sms\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Sign in or sign up with a mobile number and a 6-digit SMS code. */
class PhoneAuthController extends Controller
{
    public function send(Request $request, SmsSender $sms)
    {
        if (! AuthController::phoneEnabled()) {
            return redirect()->route('login', ['via' => 'email'])->with('status', 'الدخول برقم الجوال غير متاح حاليًا. استخدم حساب Google.');
        }
        $data = $request->validate([
            'country' => ['required', Rule::in(array_keys(Phone::COUNTRIES))],
            'phone' => ['required', 'string', 'max:20'],
        ], ['phone.required' => 'اكتب رقم الجوال.']);

        $phone = Phone::normalize($data['country'], $data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'رقم الجوال غير صحيح.']);
        }

        foreach (['otp-send:'.$phone => [1, 60], 'otp-hour:'.$phone => [5, 3600], 'otp-ip:'.$request->ip() => [10, 3600]] as $key => [$max, $decay]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['phone' => 'انتظر '.RateLimiter::availableIn($key).' ثانية قبل طلب رمز جديد.']);
            }
        }
        foreach (['otp-send:'.$phone => 60, 'otp-hour:'.$phone => 3600, 'otp-ip:'.$request->ip() => 3600] as $key => $decay) {
            RateLimiter::hit($key, $decay);
        }

        $code = (string) random_int(100000, 999999);
        Cache::put('otp:'.$phone, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(5));

        try {
            $sms->send($phone, "رمز الدخول إلى Brainify: {$code}\nصالح لمدة 5 دقائق. لا تشاركه مع أحد.");
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['phone' => 'تعذّر إرسال الرسالة. حاول بعد قليل.']);
        }

        $request->session()->put('otp_phone', $phone);
        $request->session()->put('otp_input', ['country' => $data['country'], 'phone' => $data['phone']]);

        return redirect()->route('login', ['via' => 'phone'])->with('status', 'أرسلنا رمز التحقق إلى '.Phone::mask($phone).'.');
    }

    public function verify(Request $request)
    {
        $phone = $request->session()->get('otp_phone');
        if (! $phone) {
            return redirect()->route('login', ['via' => 'phone']);
        }
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'اكتب الرمز المكوّن من 6 أرقام.',
            'code.digits' => 'الرمز مكوّن من 6 أرقام.',
        ]);

        $entry = Cache::get('otp:'.$phone);
        if (! $entry) {
            throw ValidationException::withMessages(['code' => 'انتهت صلاحية الرمز. اطلب رمزًا جديدًا.']);
        }
        if ($entry['tries'] >= 5) {
            Cache::forget('otp:'.$phone);
            throw ValidationException::withMessages(['code' => 'محاولات كثيرة. اطلب رمزًا جديدًا.']);
        }
        if (! Hash::check($request->input('code'), $entry['hash'])) {
            Cache::put('otp:'.$phone, ['hash' => $entry['hash'], 'tries' => $entry['tries'] + 1], now()->addMinutes(5));
            throw ValidationException::withMessages(['code' => 'الرمز غير صحيح.']);
        }

        Cache::forget('otp:'.$phone);
        $request->session()->forget('otp_phone');

        $user = User::where('phone', $phone)->first();
        if (! $user) {
            // new number: ask for a name before creating the account
            $request->session()->put('verified_phone', ['phone' => $phone, 'at' => now()->timestamp]);

            return redirect()->route('auth.profile');
        }

        $user->forceFill(['phone_verified_at' => now()])->save();
        Auth::login($user, true);
        $request->session()->regenerate();

        return AuthController::boardingPassFor($request, 'back', $request->session()->pull('url.intended', route('home')));
    }

    public function change(Request $request)
    {
        $request->session()->forget('otp_phone');

        return redirect()->route('login', ['via' => 'phone']);
    }

    public function showProfile(Request $request)
    {
        $pending = $request->session()->get('verified_phone');
        if (! $pending || now()->timestamp - $pending['at'] > 900) {
            return redirect()->route('login', ['via' => 'phone']);
        }

        return view('auth.profile', ['phone' => $pending['phone']]);
    }

    public function storeProfile(Request $request)
    {
        $pending = $request->session()->get('verified_phone');
        if (! $pending || now()->timestamp - $pending['at'] > 900) {
            return redirect()->route('login', ['via' => 'phone']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'اكتب اسمك.',
            'email.unique' => 'هذا البريد مسجل في حساب آخر.',
            'terms.accepted' => 'يجب الموافقة على الشروط وسياسة الخصوصية.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $pending['phone'],
            'phone_verified_at' => now(),
        ]);
        $request->session()->forget('verified_phone');
        Auth::login($user, true);
        $request->session()->regenerate();

        return AuthController::boardingPassFor($request, 'new', route('home'));
    }
}
