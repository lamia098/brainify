@extends('layouts.auth')
@section('title', 'تعيين كلمة مرور جديدة')

@section('content')
<h1>كلمة مرور جديدة</h1>
<p>اختر كلمة مرور قوية لا تستخدمها في مواقع أخرى.</p>

<form class="stack" method="post" action="{{ route('password.update') }}" novalidate>
  @csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <label class="field">
    <span class="field__label">البريد الإلكتروني</span>
    <input class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $email) }}" required dir="ltr">
    @include('partials.field-error', ['name' => 'email'])
  </label>
  <label class="field">
    <span class="field__label">كلمة المرور الجديدة</span>
    <input class="input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="new-password" dir="ltr">
    @include('partials.field-error', ['name' => 'password'])
  </label>
  <label class="field">
    <span class="field__label">تأكيد كلمة المرور</span>
    <input class="input" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr">
  </label>
  <button class="btn btn--lg btn--block" type="submit">حفظ كلمة المرور</button>
</form>
@endsection
