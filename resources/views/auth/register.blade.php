@extends('layouts.auth')
@section('title', 'إنشاء حساب')

@section('content')
<div class="auth__intro">
  <h1>إنشاء حساب</h1>
  <p>أسرع طريقة: Apple أو Google أو <a class="link" href="{{ route('login', ['via' => 'phone']) }}">رقم الجوال</a>.</p>
</div>

@include('partials.sso')

<form class="stack" method="post" action="{{ route('register') }}" novalidate>
  @csrf
  <label class="field">
    <span class="field__label">الاسم</span>
    <input class="input @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
    @include('partials.field-error', ['name' => 'name'])
  </label>
  <label class="field">
    <span class="field__label">البريد الإلكتروني</span>
    <input class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr">
    @include('partials.field-error', ['name' => 'email'])
  </label>
  <div class="grid-2">
    <label class="field">
      <span class="field__label">كلمة المرور</span>
      <input class="input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="new-password" dir="ltr">
    </label>
    <label class="field">
      <span class="field__label">تأكيد كلمة المرور</span>
      <input class="input" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr">
    </label>
  </div>
  @error('password')<span class="field-error">{{ $message }}</span>@else<span class="field__hint" style="margin-top:-10px">8 أحرف على الأقل، تحتوي على حرف ورقم.</span>@enderror
  <label class="check"><input type="checkbox" name="terms" value="1" @checked(old('terms'))> <span>أوافق على <a class="link" href="{{ route('terms') }}">الشروط وسياسة الخصوصية</a></span></label>
  @include('partials.field-error', ['name' => 'terms'])
  <button class="btn btn--lg btn--block" type="submit">إنشاء الحساب</button>
</form>

<p class="auth__switch">لديك حساب؟ <a class="link" href="{{ route('login') }}">سجّل الدخول</a></p>
@endsection
