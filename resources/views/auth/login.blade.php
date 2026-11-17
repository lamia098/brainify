@extends('layouts.auth')
@section('title', 'تسجيل الدخول')

@section('content')
<div class="auth__intro">
  <h1>أهلًا بك</h1>
  <p>ادخل بحساب Google، أو بالبريد إذا عندك حساب.</p>
</div>

@if(session('status'))<p class="alert alert--ok" role="status">{{ session('status') }}</p>@endif

@include('partials.sso')

@if($phoneEnabled ?? true)
<div class="segmented segmented--full" role="tablist" aria-label="طريقة الدخول" data-tabs>
  <a role="tab" href="{{ route('login', ['via' => 'phone']) }}" aria-selected="{{ $via === 'phone' ? 'true' : 'false' }}" data-tab="phone"><span>رقم الجوال</span></a>
  <a role="tab" href="{{ route('login', ['via' => 'email']) }}" aria-selected="{{ $via === 'email' ? 'true' : 'false' }}" data-tab="email"><span>البريد الإلكتروني</span></a>
</div>
@endif

{{-- ---------- phone ---------- --}}
<div role="tabpanel" data-panel="phone" @if($via !== 'phone' || ! ($phoneEnabled ?? true)) hidden @endif>
  @if($otpPhone)
    <form class="stack" method="post" action="{{ route('phone.verify') }}" novalidate data-otp-form>
      @csrf
      <div class="field">
        <span class="field__label">رمز التحقق</span>
        <span class="field__hint">أرسلناه برسالة نصية إلى <b dir="ltr" data-masked-phone>{{ \App\Services\Phone::mask($otpPhone) }}</b></span>
        <div class="otp" dir="ltr" data-otp>
          @for($i = 0; $i < 6; $i++)
            <input class="otp__box" inputmode="numeric" maxlength="1" aria-label="الرقم {{ $i + 1 }}" @if($i === 0) autocomplete="one-time-code" autofocus @else autocomplete="off" @endif>
          @endfor
        </div>
        <input type="hidden" name="code" data-otp-value>
        @include('partials.field-error', ['name' => 'code'])
      </div>
      <button class="btn btn--lg btn--block" type="submit">تأكيد الرمز</button>
    </form>
    <div class="otp-actions">
      <form method="post" action="{{ route('phone.send') }}">
        @csrf
        <input type="hidden" name="country" value="{{ session('otp_input.country') }}">
        <input type="hidden" name="phone" value="{{ session('otp_input.phone') }}">
        <button class="link-btn link-btn--accent" type="submit" data-resend data-wait="60">إعادة إرسال الرمز</button>
      </form>
      <form method="post" action="{{ route('phone.change') }}">@csrf<button class="link-btn" type="submit">تغيير الرقم</button></form>
    </div>
  @else
    <form class="stack" method="post" action="{{ route('phone.send') }}" novalidate>
      @csrf
      <div class="field">
        <span class="field__label">رقم الجوال</span>
        <div class="phone-input" dir="ltr">
          <label class="sr-only" for="country">رمز الدولة</label>
          <select class="select phone-input__cc" id="country" name="country">
            @foreach($countries as $code => [$label])
              <option value="{{ $code }}" @selected(old('country', '966') === (string) $code)>+{{ $code }}</option>
            @endforeach
          </select>
          <input class="input @error('phone') is-invalid @enderror" type="tel" name="phone" value="{{ old('phone') }}" inputmode="tel" autocomplete="tel-national" placeholder="5X XXX XXXX" aria-label="رقم الجوال" required>
        </div>
        @include('partials.field-error', ['name' => 'phone'])
        <span class="field__hint">سنرسل رمزًا من 6 أرقام. إن كان الرقم جديدًا ننشئ حسابك مباشرة.</span>
      </div>
      <button class="btn btn--lg btn--block" type="submit">إرسال الرمز</button>
    </form>
  @endif
</div>

{{-- ---------- email ---------- --}}
<div role="tabpanel" data-panel="email" @if($via !== 'email') hidden @endif>
  <form class="stack" method="post" action="{{ route('login') }}" novalidate>
    @csrf
    <label class="field">
      <span class="field__label">البريد الإلكتروني</span>
      <input class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr">
      @include('partials.field-error', ['name' => 'email'])
    </label>
    <label class="field">
      <span class="row-between"><span class="field__label">كلمة المرور</span><a class="link" style="font-size:13px" href="{{ route('password.request') }}">نسيت كلمة المرور؟</a></span>
      <input class="input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="current-password" dir="ltr">
      @include('partials.field-error', ['name' => 'password'])
    </label>
    <label class="check"><input type="checkbox" name="remember" value="1"> تذكرني على هذا الجهاز</label>
    <button class="btn btn--lg btn--block" type="submit">تسجيل الدخول</button>
  </form>
  <p class="auth__switch" style="margin-top:16px">ليس لديك حساب؟ <a class="link" href="{{ route('register') }}">أنشئ حسابًا</a></p>
</div>

<p class="auth__fine">بالمتابعة، أنت توافق على <a class="link" href="{{ route('terms') }}">الشروط وسياسة الخصوصية</a>.</p>
@endsection
