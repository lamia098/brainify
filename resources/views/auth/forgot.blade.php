@extends('layouts.auth')
@section('title', 'استعادة كلمة المرور')

@section('content')
<h1>استعادة كلمة المرور</h1>
<p>أدخل بريدك الإلكتروني وسنرسل لك رابطًا لتعيين كلمة مرور جديدة.</p>

@if(session('status'))<p class="alert alert--ok" role="status">{{ session('status') }}</p>@endif

<form class="stack" method="post" action="{{ route('password.email') }}" novalidate>
  @csrf
  <label class="field">
    <span class="field__label">البريد الإلكتروني</span>
    <input class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr">
    @include('partials.field-error', ['name' => 'email'])
  </label>
  <button class="btn btn--lg btn--block" type="submit">إرسال الرابط</button>
</form>

<p class="auth__switch"><a class="link" href="{{ route('login') }}">العودة إلى تسجيل الدخول</a></p>
@endsection
